#!/usr/bin/env python3
"""
Build the self-hosted web fonts in assets/fonts.

The site used to load Cormorant Garamond and DM Sans from Google Fonts: one
blocking stylesheet plus six font files from two extra origins. This script
makes three small woff2 files that render the same as what Google served:

  cormorant-garamond.woff2          roman,  weight axis 300 to 600
  cormorant-garamond-italic.woff2   italic, weight axis 300 to 400
  dm-sans.woff2                     weight axis 300 to 700, optical size fixed at 14

The axis ranges and the fixed optical size are exactly what the old Google
stylesheet delivered (checked against the served files, Dec 2026), so the
typography does not change. The glyph set is Basic Latin, Latin-1 and Latin
Extended-A (all Serbian Latin letters) plus general punctuation.

Sources (SIL Open Font License, see assets/fonts/OFL-*.txt):
  https://github.com/google/fonts/tree/main/ofl/cormorantgaramond
      CormorantGaramond[wght].ttf, CormorantGaramond-Italic[wght].ttf
  https://github.com/google/fonts/tree/main/ofl/dmsans
      DMSans[opsz,wght].ttf

Needs:  pip install fonttools brotli
Usage:  python tools/build_fonts.py <folder with the three .ttf files>
"""
import io
import os
import sys

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'assets', 'fonts')

# The stand-in font faces in assets/css/site.css (the "HC ..." families) carry a
# unicode-range that covers these blocks; widen it there if a block is added here.
RANGES = [
    (0x0020, 0x007E),  # Basic Latin
    (0x00A0, 0x00FF),  # Latin-1 Supplement
    (0x0100, 0x017F),  # Latin Extended-A: č ć đ š ž and the rest of central Europe
    (0x02BB, 0x02BC), (0x02C6, 0x02C6), (0x02DA, 0x02DA), (0x02DC, 0x02DC),
    (0x0304, 0x0304), (0x0308, 0x0308), (0x0329, 0x0329),
    (0x2000, 0x206F),  # general punctuation: dashes, quotes, ellipsis
    (0x20AC, 0x20AC), (0x2122, 0x2122), (0x2191, 0x2191), (0x2193, 0x2193),
    (0x2212, 0x2212), (0x2215, 0x2215),
]

# (source file, output name, axis limits)
FACES = [
    ('CormorantGaramond[wght].ttf', 'cormorant-garamond.woff2', {'wght': (300, 600)}),
    ('CormorantGaramond-Italic[wght].ttf', 'cormorant-garamond-italic.woff2', {'wght': (300, 400)}),
    ('DMSans[opsz,wght].ttf', 'dm-sans.woff2', {'opsz': 14, 'wght': (300, 700)}),
]


def find(src_dir, name):
    """The files may carry a folder prefix when downloaded one by one."""
    for f in os.listdir(src_dir):
        if f == name or f.endswith('-' + name):
            return os.path.join(src_dir, f)
    sys.exit('missing source font: ' + name)


def build(src_dir):
    os.makedirs(OUT, exist_ok=True)
    unicodes = [cp for lo, hi in RANGES for cp in range(lo, hi + 1)]
    for src_name, out_name, limits in FACES:
        font = TTFont(find(src_dir, src_name))
        font = instancer.instantiateVariableFont(font, limits, inplace=False)
        # Round trip through memory: the subsetter needs the gvar table rebuilt
        # after instancing (glyphs without deltas would be missing otherwise).
        buf = io.BytesIO()
        font.save(buf)
        buf.seek(0)
        font = TTFont(buf)

        opts = subset.Options()
        opts.flavor = 'woff2'
        # layout_features stays at the fontTools default (kern, liga, calt, locl, mark...):
        # the features browsers apply on their own, the same set Google kept.
        opts.name_IDs = [1, 2, 3, 4, 5, 6, 13, 14]  # keep the licence entries
        opts.notdef_outline = True
        opts.hinting = False
        opts.desubroutinize = True
        sub = subset.Subsetter(opts)
        sub.populate(unicodes=unicodes)
        sub.subset(font)

        out = os.path.join(OUT, out_name)
        font.flavor = 'woff2'
        font.save(out)
        axes = ', '.join('%s %g..%g' % (a.axisTag, a.minValue, a.maxValue) for a in font['fvar'].axes)
        print('%-34s %6.1f KB  glyphs %d  axes: %s' % (out_name, os.path.getsize(out) / 1024,
                                                      len(font.getGlyphOrder()), axes))


if __name__ == '__main__':
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    build(sys.argv[1])
