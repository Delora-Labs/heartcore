#!/usr/bin/env python3
"""
HeartCore media build: original photos and clips -> web assets.

  photos  -> assets/img/<slot>.webp   (cropped to the slot's aspect, resized)
  clips   -> assets/video/<name>.mp4  (H.264, 25 fps, faststart; muted unless audio)
  posters -> assets/img/poster-<name>.webp (one frame of a clip)

Each slot below is one line: to swap a photo, change its source file name and
re-run. Only stale outputs are rebuilt (source newer than output), unless --force.

Usage (from the project root):
  python tools/build_media.py --src "C:/path/to/originals"
  python tools/build_media.py --src ... --only home-intro svc-group --force

Requires ffmpeg and ffprobe on PATH. Originals are not committed (see .gitignore:
data/), the default --src is data/media.

The team portraits (team-*.webp, jana-canva.webp) and joseph.webp came from the
earlier, already processed photo set and are not rebuilt here.
"""

import argparse
import json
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
    # Studio Vozdovac
    "vozdovac-hero":      ("198A1742.jpg", None,  2000, 0.50, 0.50),
    "vozdovac-card":      ("198A1222.jpg", 4 / 3, 1400, 0.50, 0.50),
    "vozdovac-gallery-1": ("198A1749.jpg", 3 / 4, 1200, 0.55, 0.50),
    "vozdovac-gallery-2": ("198A1221.jpg", 3 / 2, 1200, 0.50, 0.50),
    "vozdovac-gallery-3": ("198A1764.jpg", 3 / 2, 1200, 0.50, 0.50),
    # HeartCore Classical (not open yet: apparatus details, no room shots)
    "classical-card":     ("198A1790.jpg", 3 / 2, 1400, 0.50, 0.62),
    "classical-hero":     ("198A1732.jpg", None,  2000, 0.50, 0.50),
    # O Pilates metodi
    "method-detail":      ("198A1791.jpg", 4 / 5, 400,  0.50, 0.60),
    # Edukacija
    "edu-klasicni":       ("198A1304.jpg", 16 / 7, 1800, 0.50, 0.45),
    "edu-savremeni":      ("198A1497.jpg", 16 / 7, 1800, 0.50, 0.40),
}

# Social preview (og:image) stays JPEG and in colour: every platform reads it.
OG = ("og", "198A1628.jpg", 1200, 630, 0.50, 0.42)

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


def build_photo(src_dir, name, spec, force):
    file, aspect, width, fx, fy = spec
    src, out = src_dir / file, IMG_OUT / f"{name}.webp"
    if not stale(src, out, force):
        return None
    vf = ",".join(crop_filter(src, aspect, fx, fy) + [f"scale={width}:-2:flags=lanczos", "format=yuv420p"])
    run(["ffmpeg", "-v", "error", "-y", "-i", str(src), "-vf", vf, *WEBP, str(out)])
    return out


def build_og(src_dir, force):
    name, file, w, h, fx, fy = OG
    src, out = src_dir / file, IMG_OUT / f"{name}.jpg"
    if not stale(src, out, force):
        return None
    vf = ",".join(crop_filter(src, w / h, fx, fy) + [f"scale={w}:{h}:flags=lanczos"])
    run(["ffmpeg", "-v", "error", "-y", "-i", str(src), "-vf", vf, "-q:v", "3", str(out)])
    return out


def build_video(src_dir, name, spec, force):
    file, w, h, crf, audio = spec
    src, out = src_dir / file, VIDEO_OUT / f"{name}.mp4"
    if not stale(src, out, force):
        return None
    cmd = ["ffmpeg", "-v", "error", "-y", "-i", str(src),
           "-vf", f"scale={w}:{h}:flags=lanczos,fps=25,format=yuv420p",
           "-c:v", "libx264", "-preset", "slow", "-crf", str(crf), "-profile:v", "high",
           "-maxrate", "4M" if w >= 1920 else "2.5M", "-bufsize", "8M",
           "-g", "50", "-colorspace", "bt709", "-color_primaries", "bt709", "-color_trc", "bt709",
           "-movflags", "+faststart", "-map_metadata", "-1"]
    cmd += ["-c:a", "aac", "-b:a", "128k", "-ac", "2"] if audio else ["-an"]
    run(cmd + [str(out)])
    return out


def build_poster(src_dir, name, spec, force):
    file, second, width = spec
    src, out = src_dir / file, IMG_OUT / f"poster-{name}.webp"
    if not stale(src, out, force):
        return None
    run(["ffmpeg", "-v", "error", "-y", "-ss", str(second), "-i", str(src), "-frames:v", "1",
         "-vf", f"scale={width}:-2:flags=lanczos,format=yuv420p", *WEBP, str(out)])
    return out


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--src", default=str(ROOT / "data" / "media"), help="folder with the original photos and clips")
    ap.add_argument("--only", nargs="*", help="build only these slot names")
    ap.add_argument("--force", action="store_true", help="rebuild even if the output is up to date")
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

    for fn, name, spec in jobs:
        missing = src_dir / spec[0]
        if not missing.is_file():
            sys.exit(f"{name}: source not found: {missing}")
        out = fn(src_dir, name, spec, args.force)
        print(f"  built  {out.relative_to(ROOT)}  ({out.stat().st_size // 1024} KB)" if out else f"  fresh  {name}")
    if pick("og"):
        out = build_og(src_dir, args.force)
        print(f"  built  {out.relative_to(ROOT)}" if out else "  fresh  og")


if __name__ == "__main__":
    main()
