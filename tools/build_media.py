#!/usr/bin/env python3
"""
HeartCore media build: original photos and clips -> web assets.

  photos  -> assets/img/<slot>.webp          (cropped to the slot's aspect, resized)
             assets/img/<slot>-<width>w.webp narrower copies of the same crop (srcset)
  clips   -> assets/video/<name>.mp4         (H.264, 25 fps, faststart; muted unless audio)
  posters -> assets/img/poster-<name>.webp   (one frame of a clip), with copies as above
  social  -> assets/img/og*.jpg              (1200x630 link previews)

Each slot below is one line: to swap a photo, change its source file name and
re-run. Only stale outputs are rebuilt (source newer than output), unless --force.

Usage (from the project root):
  python tools/build_media.py --src "C:/path/to/originals"
  python tools/build_media.py --src ... --only home-intro svc-group --force
  python tools/build_media.py --src ... --prune     (also delete copies no longer listed)

Requires ffmpeg and ffprobe on PATH. Originals are not committed (see .gitignore:
data/), the default --src is data/media.

The team portraits (team-*.webp, jana-canva.webp) and joseph.webp came from the
earlier, already processed photo set and are not rebuilt here; the narrower copies
of the team portraits are scaled down from those finished files (DERIVED).
"""

import argparse
import json
import re
import shutil
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
IMG_OUT = ROOT / "assets" / "img"
VIDEO_OUT = ROOT / "assets" / "video"

# slot: (source, aspect w/h or None to keep, output width, focus x, focus y)
# Focus is where the crop centres (0 = left/top, 1 = right/bottom).
PHOTOS = {
    # Home
    "home-intro":         ("198A1628.jpg", 4 / 5, 1200, 0.50, 0.50),
    "svc-classical":      ("198A1595.jpg", 3 / 2, 1200, 0.50, 0.50),
    "svc-contemporary":   ("198A1537.jpg", 3 / 2, 1200, 0.50, 0.50),
    "svc-group":          ("198A1552.jpg", 3 / 2, 1200, 0.50, 0.50),
    "dragana-home":       ("198A1413.jpg", 4 / 5, 1200, 0.50, 0.40),
    # Dragana / O nama
    "dragana":            ("198A1402.jpg", 4 / 5, 1200, 0.50, 0.40),
    "dragana-about":      ("198A1690.jpg", 4 / 5, 1200, 0.50, 0.40),
    "about-mission":      ("198A1646.jpg", 3 / 4, 1200, 0.45, 0.50),
    # Studio Vozdovac. The hero is a wide photo; on a phone held upright only its middle
    # third shows, so phones get that part as a file of its own (vozdovac-hero-m). It is
    # a little wider (3:5) than the frame ever is on a phone, so the picture is framed
    # exactly as the wide photo was.
    "vozdovac-hero":      ("198A1742.jpg", None,  2000, 0.50, 0.50),
    "vozdovac-hero-m":    ("198A1742.jpg", 3 / 5, 1080, 0.50, 0.50),
    "vozdovac-card":      ("198A1222.jpg", 4 / 3, 1400, 0.50, 0.50),
    "vozdovac-gallery-1": ("198A1749.jpg", 3 / 4, 1200, 0.55, 0.50),
    # The two small gallery frames are nearly square (between 1.07:1 and 1.16:1, by
    # screen width) and show the middle of a wide photo. The files are cut to 7:6, just
    # wider than the frame ever is: the framing on the page is what a 3:2 file gave,
    # without the sides nobody sees.
    "vozdovac-gallery-2": ("198A1221.jpg", 7 / 6, 1080, 0.50, 0.50),
    "vozdovac-gallery-3": ("198A1764.jpg", 7 / 6, 1080, 0.50, 0.50),
    # HeartCore Classical (not open yet: apparatus details, no room shots)
    "classical-card":     ("198A1790.jpg", 3 / 2, 1400, 0.50, 0.62),
    "classical-hero":     ("198A1732.jpg", None,  2000, 0.50, 0.50),
    # O Pilates metodi
    "method-detail":      ("198A1791.jpg", 4 / 5, 400,  0.50, 0.60),
    # Edukacija
    "edu-klasicni":       ("198A1304.jpg", 16 / 7, 1800, 0.50, 0.45),
    "edu-savremeni":      ("198A1497.jpg", 16 / 7, 1800, 0.50, 0.40),
}

# Narrower copies for srcset, written as <name>-<width>w.webp. The browser takes the
# smallest file that still fills the frame on that screen, so a phone no longer
# downloads the desktop file. The widths follow the frame each photo sits in (phone,
# tablet and desktop column, plain and dense screens). hc_img() in app/helpers.php
# offers every copy it finds: a width added or removed here needs no change in the
# views. Keys are output names (posters with their "poster-" prefix).
_PORTRAIT = (480, 560, 640, 720, 800, 1000)   # half a desktop column, the full width of a phone
_CARD     = (360, 540, 720, 960)    # a third of the desktop row
_GALLERY  = (400, 560, 720, 960)
_GALLERY_S = (320, 400, 560, 720, 900)   # the two small gallery frames (1080 px files)
_WIDE     = (480, 720, 960, 1280)   # full container width
_POSTER   = (400, 540)              # upright 720 px frames of the clips
COPIES = {
    "home-intro": _PORTRAIT, "dragana-home": _PORTRAIT, "dragana": _PORTRAIT,
    "dragana-about": _PORTRAIT, "about-mission": _PORTRAIT,
    "svc-classical": _CARD, "svc-contemporary": _CARD, "svc-group": _CARD,
    "vozdovac-hero": (1280, 1440, 1680),
    "vozdovac-hero-m": (640, 800),
    "vozdovac-card": _PORTRAIT,
    "vozdovac-gallery-1": _GALLERY, "vozdovac-gallery-2": _GALLERY_S, "vozdovac-gallery-3": _GALLERY_S,
    "method-detail": (240,),
    "edu-klasicni": _WIDE, "edu-savremeni": _WIDE,
    "poster-hero": (1280, 1680),
    "poster-loop-reformer": _POSTER, "poster-loop-meditacija": _POSTER,
    "poster-reel-klasicni": _POSTER, "poster-reel-joes-gym": _POSTER, "poster-reel-individualni": _POSTER,
    # scaled down from the finished files (see DERIVED)
    "team-milena": (400, 560, 720, 960),
    "team-jana": (400, 560, 720),
}

# Finished assets without an original in the source folder (see the note at the top):
# their narrower copies are scaled down from the asset itself.
DERIVED = ("team-milena", "team-jana")

# Social previews (og:image): 1200x630 JPEG, in colour, because every platform reads
# that. name: (source, focus x, focus y). "og" is the default for every page;
# hc_social_image() in app/seo.php uses og-<page> for a page when the file exists.
OG_SIZE = (1200, 630)
OG = {
    "og":               ("198A1628.jpg", 0.50, 0.42),
    "og-studio":        ("198A1742.jpg", 0.50, 0.50),
    "og-dragana":       ("198A1402.jpg", 0.50, 0.30),
    "og-edu-klasicni":  ("198A1304.jpg", 0.50, 0.45),
    "og-edu-savremeni": ("198A1497.jpg", 0.50, 0.40),
}

# name: (source clip, width, height, crf, keep audio)
VIDEOS = {
    "hero-1080":         ("16x9 Landing page video.mov", 1920, 1080, 24, False),
    "hero-720":          ("16x9 Landing page video.mov", 1280, 720, 25, False),
    "hero-m":            ("Reel 4 - Atmosfera.mov", 720, 1280, 26, False),
    "loop-reformer":     ("ISECAK VIEA.mov", 720, 1280, 27, False),
    "loop-meditacija":   ("isecak.mov", 720, 1280, 27, False),
    "reel-klasicni":     ("Reel 1 - Klasicni pilates - Cinematic V2.mov", 720, 1280, 26, True),
    "reel-joes-gym":     ("Reel 2 - Joe's Gym.mov", 720, 1280, 26, True),
    "reel-individualni": ("Reel 3 - Individualni trening.mov", 720, 1280, 26, True),
}

# poster-<name>: (source clip, second, width). Loops start on their first frame so
# the poster hands over to the video without a jump; reels use a frame without
# burned-in subtitles.
POSTERS = {
    "hero":              ("16x9 Landing page video.mov", 0, 1920),
    "hero-m":            ("Reel 4 - Atmosfera.mov", 0, 720),
    "loop-reformer":     ("ISECAK VIEA.mov", 0, 720),
    "loop-meditacija":   ("isecak.mov", 0, 720),
    "reel-klasicni":     ("Reel 1 - Klasicni pilates - Cinematic V2.mov", 8, 720),
    "reel-joes-gym":     ("Reel 2 - Joe's Gym.mov", 12, 720),
    "reel-individualni": ("Reel 3 - Individualni trening.mov", 16, 720),
}

WEBP = ["-c:v", "libwebp", "-quality", "80", "-compression_level", "6", "-preset", "photo"]


def run(cmd):
    res = subprocess.run(cmd, capture_output=True, text=True)
    if res.returncode != 0:
        sys.exit("ffmpeg failed:\n" + " ".join(cmd) + "\n" + res.stderr[-2000:])


def size_of(path):
    out = subprocess.run(
        ["ffprobe", "-v", "error", "-select_streams", "v:0",
         "-show_entries", "stream=width,height", "-of", "json", str(path)],
        capture_output=True, text=True, check=True).stdout
    s = json.loads(out)["streams"][0]
    return s["width"], s["height"]


def crop_filter(src, aspect, fx, fy):
    """Largest crop of the given aspect, centred on the focus point."""
    if aspect is None:
        return []
    w, h = size_of(src)
    if w / h > aspect:
        cw, ch = round(h * aspect), h
    else:
        cw, ch = w, round(w / aspect)
    x = min(max(round(fx * w - cw / 2), 0), w - cw)
    y = min(max(round(fy * h - ch / 2), 0), h - ch)
    return [f"crop={cw}:{ch}:{x}:{y}"]


def stale(src, out, force):
    return force or not out.exists() or out.stat().st_mtime < src.stat().st_mtime


def outputs(name, width):
    """(width, file) for an asset and its narrower copies."""
    copies = [w for w in COPIES.get(name, ()) if w < width]
    return [(width, IMG_OUT / f"{name}.webp")] + [(w, IMG_OUT / f"{name}-{w}w.webp") for w in copies]


def build_photo(src_dir, name, spec, force):
    file, aspect, width, fx, fy = spec
    src, crop, built = src_dir / file, None, []
    for w, out in outputs(name, width):
        if not stale(src, out, force):
            continue
        if crop is None:
            crop = crop_filter(src, aspect, fx, fy)
        vf = ",".join(crop + [f"scale={w}:-2:flags=lanczos", "format=yuv420p"])
        run(["ffmpeg", "-v", "error", "-y", "-i", str(src), "-vf", vf, *WEBP, str(out)])
        built.append(out)
    return built


def build_derived(name, force):
    """Narrower copies of a finished asset that has no original."""
    src, built = IMG_OUT / f"{name}.webp", []
    if not src.is_file():
        sys.exit(f"{name}: asset not found: {src}")
    for w, out in outputs(name, size_of(src)[0])[1:]:
        if not stale(src, out, force):
            continue
        run(["ffmpeg", "-v", "error", "-y", "-i", str(src),
             "-vf", f"scale={w}:-2:flags=lanczos,format=yuv420p", *WEBP, str(out)])
        built.append(out)
    return built


def build_og(src_dir, name, spec, force):
    file, fx, fy = spec
    w, h = OG_SIZE
    src, out = src_dir / file, IMG_OUT / f"{name}.jpg"
    if not stale(src, out, force):
        return []
    vf = ",".join(crop_filter(src, w / h, fx, fy) + [f"scale={w}:{h}:flags=lanczos"])
    run(["ffmpeg", "-v", "error", "-y", "-i", str(src), "-vf", vf, "-q:v", "3", str(out)])
    return [out]


def build_video(src_dir, name, spec, force):
    file, w, h, crf, audio = spec
    src, out = src_dir / file, VIDEO_OUT / f"{name}.mp4"
    if not stale(src, out, force):
        return []
    cmd = ["ffmpeg", "-v", "error", "-y", "-i", str(src),
           "-vf", f"scale={w}:{h}:flags=lanczos,fps=25,format=yuv420p",
           "-c:v", "libx264", "-preset", "slow", "-crf", str(crf), "-profile:v", "high",
           "-maxrate", "4M" if w >= 1920 else "2.5M", "-bufsize", "8M",
           "-g", "50", "-colorspace", "bt709", "-color_primaries", "bt709", "-color_trc", "bt709",
           "-movflags", "+faststart", "-map_metadata", "-1"]
    cmd += ["-c:a", "aac", "-b:a", "128k", "-ac", "2"] if audio else ["-an"]
    run(cmd + [str(out)])
    return [out]


def build_poster(src_dir, name, spec, force):
    file, second, width = spec
    src, built = src_dir / file, []
    for w, out in outputs(f"poster-{name}", width):
        if not stale(src, out, force):
            continue
        run(["ffmpeg", "-v", "error", "-y", "-ss", str(second), "-i", str(src), "-frames:v", "1",
             "-vf", f"scale={w}:-2:flags=lanczos,format=yuv420p", *WEBP, str(out)])
        built.append(out)
    return built


def orphans():
    """Copies on disk that COPIES no longer lists. hc_img() would still offer them."""
    found = []
    for f in sorted(IMG_OUT.glob("*-*w.webp")):
        m = re.fullmatch(r"(.+)-(\d{3,4})w\.webp", f.name)
        if m and int(m.group(2)) not in COPIES.get(m.group(1), ()):
            found.append(f)
    return found


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--src", default=str(ROOT / "data" / "media"), help="folder with the original photos and clips")
    ap.add_argument("--only", nargs="*", help="build only these slot names")
    ap.add_argument("--force", action="store_true", help="rebuild even if the output is up to date")
    ap.add_argument("--prune", action="store_true", help="delete narrower copies that are no longer listed in COPIES")
    args = ap.parse_args()

    for tool in ("ffmpeg", "ffprobe"):
        if not shutil.which(tool):
            sys.exit(f"{tool} not found on PATH")
    src_dir = Path(args.src)
    if not src_dir.is_dir():
        sys.exit(f"source folder not found: {src_dir}")
    IMG_OUT.mkdir(parents=True, exist_ok=True)
    VIDEO_OUT.mkdir(parents=True, exist_ok=True)

    wanted = set(args.only or [])
    pick = lambda n: not wanted or n in wanted

    jobs = [(build_photo, n, s) for n, s in PHOTOS.items() if pick(n)]
    jobs += [(build_poster, n, s) for n, s in POSTERS.items() if pick(n) or pick(f"poster-{n}")]
    jobs += [(build_video, n, s) for n, s in VIDEOS.items() if pick(n)]
    jobs += [(build_og, n, s) for n, s in OG.items() if pick(n)]

    def report(name, built):
        for out in built:
            print(f"  built  {out.relative_to(ROOT)}  ({out.stat().st_size // 1024} KB)")
        if not built:
            print(f"  fresh  {name}")

    for fn, name, spec in jobs:
        missing = src_dir / spec[0]
        if not missing.is_file():
            sys.exit(f"{name}: source not found: {missing}")
        report(name, fn(src_dir, name, spec, args.force))
    for name in DERIVED:
        if pick(name):
            report(name, build_derived(name, args.force))

    for f in orphans():
        if args.prune:
            f.unlink()
            print(f"  pruned {f.relative_to(ROOT)}")
        else:
            print(f"  note   {f.relative_to(ROOT)} is not listed in COPIES (--prune deletes it)")


if __name__ == "__main__":
    main()
