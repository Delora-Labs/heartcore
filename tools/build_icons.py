#!/usr/bin/env python3
"""
Build the favicon set in assets/img/icons from the HeartCore logo mark (the heart
outline with the centre dot that sits next to the wordmark in the header).

  favicon.svg            vector icon, dark rounded tile, light heart
  favicon.ico            16, 32 and 48 px (served at /favicon.ico by index.php)
  favicon-48.png, favicon-96.png
  apple-touch-icon.png   180 px, full bleed (iOS rounds the corners itself)
  icon-192.png, icon-512.png            for the web app manifest
  icon-maskable-512.png                 same, mark inside the maskable safe zone

The mark is drawn straight from its path (signed distance, anti-aliased), so the
only dependency is numpy. To use a different icon, replace the files; the names
are referenced in app/views/layout.php and index.php.

Usage (from the project root):  python tools/build_icons.py
"""
import struct
import zlib
from pathlib import Path

import numpy as np

OUT = Path(__file__).resolve().parent.parent / "assets" / "img" / "icons"

INK = (0x1A, 0x1A, 0x1A)      # --hc-black
PAPER = (0xFB, 0xF8, 0xF3)    # --hc-white
VIEW = 28.0                   # the logo viewBox is 28 x 28

# Cubic segments of the heart outline, from app/views/partials/nav.php.
HEART = [
    ((14, 24), (14, 24), (4, 17.5), (4, 10.5)),
    ((4, 10.5), (4, 7.46243), (6.46243, 5), (9.5, 5)),
    ((9.5, 5), (11.4, 5), (13.1, 6), (14, 7.5)),
    ((14, 7.5), (14.9, 6), (16.6, 5), (18.5, 5)),
    ((18.5, 5), (21.5376, 5), (24, 7.46243), (24, 10.5)),
    ((24, 10.5), (24, 17.5), (14, 24), (14, 24)),
]
HEART_D = ("M14 24C14 24 4 17.5 4 10.5C4 7.46243 6.46243 5 9.5 5C11.4 5 13.1 6 14 7.5"
           "C14.9 6 16.6 5 18.5 5C21.5376 5 24 7.46243 24 10.5C24 17.5 14 24 14 24Z")
DOT = (14.0, 13.0, 1.5)
CENTRE = (14.0, 14.5)          # visual centre of the mark


def polyline():
    pts = []
    t = np.linspace(0.0, 1.0, 48)[:, None]
    for p0, p1, p2, p3 in HEART:
        p0, p1, p2, p3 = (np.array(p, dtype=float) for p in (p0, p1, p2, p3))
        pts.append((1 - t) ** 3 * p0 + 3 * (1 - t) ** 2 * t * p1 + 3 * (1 - t) * t ** 2 * p2 + t ** 3 * p3)
    return np.vstack(pts)


def dist_to_polyline(px, py, pts):
    """Distance from every pixel centre to the closest polyline segment."""
    a, b = pts[:-1], pts[1:]
    ab = b - a
    len2 = np.maximum((ab ** 2).sum(axis=1), 1e-12)
    best = np.full(px.shape, np.inf)
    for i in range(len(a)):  # one segment at a time keeps memory flat
        t = np.clip(((px - a[i, 0]) * ab[i, 0] + (py - a[i, 1]) * ab[i, 1]) / len2[i], 0.0, 1.0)
        d = np.hypot(px - (a[i, 0] + t * ab[i, 0]), py - (a[i, 1] + t * ab[i, 1]))
        best = np.minimum(best, d)
    return best


def render(size, stroke, mark_scale, radius, transparent_corners):
    """RGBA icon. stroke and radius are in viewBox units, mark_scale zooms the mark
    around its centre (below 1 = more padding)."""
    unit = VIEW / size                                   # one pixel in viewBox units
    ys, xs = np.mgrid[0:size, 0:size]
    vx = (xs + 0.5) * unit
    vy = (ys + 0.5) * unit
    # map the pixel into the mark's own coordinates
    mx = CENTRE[0] + (vx - VIEW / 2) / mark_scale
    my = CENTRE[1] + (vy - VIEW / 2) / mark_scale
    aa = unit / mark_scale                               # anti-alias ramp width

    d = dist_to_polyline(mx, my, polyline())
    ink = np.clip(0.5 + (stroke / 2 - d) / aa, 0.0, 1.0)
    dd = np.hypot(mx - DOT[0], my - DOT[1])
    ink = np.maximum(ink, np.clip(0.5 + (DOT[2] * (1.0 if stroke < 2 else 1.15) - dd) / aa, 0.0, 1.0))

    if transparent_corners and radius > 0:
        qx = np.abs(vx - VIEW / 2) - (VIEW / 2 - radius)
        qy = np.abs(vy - VIEW / 2) - (VIEW / 2 - radius)
        sd = np.hypot(np.maximum(qx, 0), np.maximum(qy, 0)) + np.minimum(np.maximum(qx, qy), 0) - radius
        alpha = np.clip(0.5 - sd / unit, 0.0, 1.0)
    else:
        alpha = np.ones((size, size))

    img = np.zeros((size, size, 4), dtype=np.uint8)
    for c in range(3):
        img[..., c] = np.round(INK[c] + (PAPER[c] - INK[c]) * ink).astype(np.uint8)
    img[..., 3] = np.round(alpha * 255).astype(np.uint8)
    return img


def png_bytes(img):
    h, w, _ = img.shape
    raw = b"".join(b"\x00" + img[y].tobytes() for y in range(h))

    def chunk(tag, data):
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data) & 0xFFFFFFFF)

    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 6, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(raw, 9)) + chunk(b"IEND", b""))


def ico_bytes(pngs):
    """ICO container with PNG payloads (read by every current browser)."""
    head = struct.pack("<HHH", 0, 1, len(pngs))
    offset = 6 + 16 * len(pngs)
    entries, blobs = b"", b""
    for size, data in pngs:
        entries += struct.pack("<BBBBHHII", size % 256, size % 256, 0, 0, 1, 32, len(data), offset)
        offset += len(data)
        blobs += data
    return head + entries + blobs


def stroke_for(size):
    # thin strokes vanish on small tiles, so the line gets heavier as the icon shrinks
    if size <= 16:
        return 2.5
    if size <= 32:
        return 2.1
    if size <= 48:
        return 1.8
    return 1.5


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    written = []

    def save(name, data):
        (OUT / name).write_bytes(data)
        written.append((name, len(data)))

    tile = lambda s: png_bytes(render(s, stroke_for(s), 1.12 if s <= 32 else 1.0, 6.0, True))
    save("favicon.ico", ico_bytes([(s, tile(s)) for s in (16, 32, 48)]))
    save("favicon-48.png", tile(48))
    save("favicon-96.png", tile(96))
    full = lambda s, scale: png_bytes(render(s, 1.5, scale, 0.0, False))
    save("apple-touch-icon.png", full(180, 0.92))
    save("icon-192.png", tile(192))
    save("icon-512.png", tile(512))
    save("icon-maskable-512.png", full(512, 0.72))

    svg = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28">'
           '<rect width="28" height="28" rx="6" fill="#1A1A1A"/>'
           '<g transform="translate(0 -0.5)" fill="none" stroke="#FBF8F3" stroke-width="1.6" stroke-linejoin="round">'
           '<path d="' + HEART_D + '"/></g>'
           '<circle cx="14" cy="12.5" r="1.6" fill="#FBF8F3"/></svg>\n')
    save("favicon.svg", svg.encode("utf-8"))

    for name, n in written:
        print("  %-26s %6.1f KB" % (name, n / 1024))


if __name__ == "__main__":
    main()
