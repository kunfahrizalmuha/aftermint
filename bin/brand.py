"""
Builds the Aftermint brand files in assets/brand/ (SVG). Run from the project root: python bin/brand.py
The wordmark is Red Hat Display at weight 750, converted to outlines with its own kerning, so the files need no font.

The mark is a survival curve: a Kaplan-Meier step line that drops hard at first and then flattens, the way launchpad
tokens die off, ending in one green dot, the token still trading. Green is used for that dot and nothing else.
"""
import os
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'assets', 'brand')
os.makedirs(OUT, exist_ok=True)

INK = '#171d26'
PAPER = '#f9fafc'
ALIVE = '#0a924b'
ALIVE_DARK = '#54c57a'
DARK_BG = '#0d1014'
DARK_TEXT = '#eceff2'

# ---------------------------------------------------------------- the mark (48 unit grid)
# Steps: 100% flat, a hard early drop, smaller drops, a long flat tail to the survivor.
# Each drop is about half the one before (11, 6, 3 units): the half-life, drawn. The long flat tail is the few
# that last; the dot is the one still trading.
STEPS = [(8, 12), (15, 12), (15, 24), (22, 24), (22, 30), (28, 30), (28, 33), (37.5, 33)]
DOT = (37.5, 33, 4.2)
STROKE = 3.4
# Small sizes (favicons): fewer, bolder steps so it still reads at 16 px.
STEPS_SMALL = [(8, 12), (17, 12), (17, 25), (26, 25), (26, 32), (36, 32)]
DOT_SMALL = (36, 32, 5.2)
STROKE_SMALL = 5.4
RX = 10


def poly(points):
    d = 'M%g %g' % points[0]
    for (x0, y0), (x, y) in zip(points, points[1:]):
        d += (' H%g' % x) if y == y0 else (' V%g' % y)
    return d


def mark(square, line, dot, small=False, size=48, title='Aftermint'):
    steps, (cx, cy, r), sw = (STEPS_SMALL, DOT_SMALL, STROKE_SMALL) if small else (STEPS, DOT, STROKE)
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="%d" height="%d" role="img" aria-label="%s">'
            '<rect width="48" height="48" rx="%g" fill="%s"/>'
            '<path d="%s" fill="none" stroke="%s" stroke-width="%g" stroke-linejoin="miter" stroke-linecap="butt"/>'
            '<circle cx="%g" cy="%g" r="%g" fill="%s"/></svg>'
            % (size, size, title, RX, square, poly(steps), line, sw, cx, cy, r, dot))


def mark_mono(color):
    """One color: the square with the curve and the dot cut out, for stamps, print and single-color uses."""
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="48" height="48" role="img" aria-label="Aftermint">'
            '<defs><mask id="m"><rect width="48" height="48" fill="#fff"/>'
            '<path d="%s" fill="none" stroke="#000" stroke-width="%g" stroke-linejoin="miter"/>'
            '<circle cx="%g" cy="%g" r="%g" fill="#000"/></mask></defs>'
            '<rect width="48" height="48" rx="%g" fill="%s" mask="url(#m)"/></svg>'
            % (poly(STEPS), STROKE, DOT[0], DOT[1], DOT[2], RX, color))


# ---------------------------------------------------------------- the wordmark (outlines)
font = TTFont(os.path.join(ROOT, 'assets', 'fonts', 'red-hat-display.woff2'))
font = instantiateVariableFont(font, {'wght': 750})
UPM = font['head'].unitsPerEm
CAP = font['OS/2'].sCapHeight
glyphs = font.getGlyphSet()
cmap = font.getBestCmap()
hmtx = font['hmtx']


def kern_table():
    """Pair adjustments (x advance) from GPOS PairPos lookups, formats 1 and 2."""
    pairs = {}
    gpos = font['GPOS'].table
    for lookup in gpos.LookupList.Lookup:
        subs = lookup.SubTable
        if lookup.LookupType == 9:
            subs = [s.ExtSubTable for s in subs]
        elif lookup.LookupType != 2:
            continue
        for st in subs:
            if getattr(st, 'LookupType', 2) != 2:
                continue
            cov = st.Coverage.glyphs
            if st.Format == 1:
                for i, first in enumerate(cov):
                    for pvr in st.PairSet[i].PairValueRecord:
                        v = pvr.Value1.XAdvance if pvr.Value1 is not None and hasattr(pvr.Value1, 'XAdvance') else 0
                        if v:
                            pairs.setdefault((first, pvr.SecondGlyph), v)
            elif st.Format == 2:
                c1 = st.ClassDef1.classDefs if st.ClassDef1 else {}
                c2 = st.ClassDef2.classDefs if st.ClassDef2 else {}
                pairs.setdefault('__class__', []).append((set(cov), c1, c2, st.Class1Record))
    return pairs


KERN = kern_table()


def kern(a, b):
    if (a, b) in KERN:
        return KERN[(a, b)]
    for cov, c1, c2, recs in KERN.get('__class__', []):
        if a in cov:
            rec = recs[c1.get(a, 0)].Class2Record[c2.get(b, 0)]
            v = rec.Value1.XAdvance if rec.Value1 is not None and hasattr(rec.Value1, 'XAdvance') else 0
            if v:
                return v
    return 0


def wordmark_path(text, size, x0, baseline, tracking=-0.012):
    """SVG path data for text at font size `size` (SVG units), left edge x0, on `baseline`. Returns (d, width)."""
    scale = size / UPM
    x = 0.0
    d = []
    names = [cmap[ord(c)] for c in text]
    for i, name in enumerate(names):
        pen = SVGPathPen(glyphs)
        tp = TransformPen(pen, (scale, 0, 0, -scale, x0 + x * scale, baseline))
        glyphs[name].draw(tp)
        d.append(pen.getCommands())
        adv = hmtx[name][0]
        if i + 1 < len(names):
            adv += kern(name, names[i + 1])
            adv += tracking * UPM
        x += adv
    # Tight right edge from the outline, not the advance.
    bp = BoundsPen(glyphs)
    last = names[-1]
    glyphs[last].draw(bp)
    width = (x - hmtx[last][0]) * scale + (bp.bounds[2] if bp.bounds else hmtx[last][0]) * scale
    return ' '.join(d), width


def wordmark(color, size=40):
    cap = CAP * size / UPM
    d, w = wordmark_path('Aftermint', size, 0, cap)
    h = cap + size * 0.02
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %.2f %.2f" width="%.0f" height="%.0f" role="img" aria-label="Aftermint">'
            '<path d="%s" fill="%s"/></svg>' % (w, h + 0.5, w, h + 0.5, d, color))


def lockup(square, line, dot, text):
    """Mark (48) + 13 unit gap + wordmark with its cap height at half the mark, centered on it."""
    size = 34
    cap = CAP * size / UPM
    baseline = 24 + cap / 2
    d, w = wordmark_path('Aftermint', size, 48 + 13, baseline)
    W = 48 + 13 + w + 1
    inner = mark(square, line, dot).split('>', 1)[1].rsplit('</svg>', 1)[0]
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %.2f 48" width="%.0f" height="48" role="img" aria-label="Aftermint">'
            '%s<path d="%s" fill="%s"/></svg>' % (W, W, inner, d, text))


files = {
    'aftermint-mark.svg': mark(INK, PAPER, ALIVE),
    'aftermint-mark-dark.svg': mark(DARK_TEXT, DARK_BG, ALIVE_DARK),
    'aftermint-mark-mono.svg': mark_mono(INK),
    'aftermint-mark-small.svg': mark(INK, PAPER, ALIVE, small=True),
    'aftermint-mark-small-dark.svg': mark(DARK_TEXT, DARK_BG, ALIVE_DARK, small=True),
    'aftermint-wordmark.svg': wordmark(INK),
    'aftermint-wordmark-dark.svg': wordmark(DARK_TEXT),
    'aftermint-lockup.svg': lockup(INK, PAPER, ALIVE, INK),
    'aftermint-lockup-dark.svg': lockup(DARK_TEXT, DARK_BG, ALIVE_DARK, DARK_TEXT),
}
for name, svg in files.items():
    with open(os.path.join(OUT, name), 'w', encoding='utf-8', newline='\n') as f:
        f.write(svg + '\n')

# Favicon: small geometry, follows the OS theme.
fav = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><style>.s{fill:%s}.l{stroke:%s}.d{fill:%s}'
       '@media (prefers-color-scheme:dark){.s{fill:%s}.l{stroke:%s}.d{fill:%s}}</style>'
       '<rect class="s" width="48" height="48" rx="%g"/><path class="l" d="%s" fill="none" stroke-width="%g" stroke-linejoin="miter"/>'
       '<circle class="d" cx="%g" cy="%g" r="%g"/></svg>\n'
       % (INK, PAPER, ALIVE, DARK_TEXT, DARK_BG, ALIVE_DARK, RX, poly(STEPS_SMALL), STROKE_SMALL, DOT_SMALL[0], DOT_SMALL[1], DOT_SMALL[2]))
with open(os.path.join(ROOT, 'assets', 'img', 'favicon.svg'), 'w', encoding='utf-8', newline='\n') as f:
    f.write(fav)

# The inline header mark (currentColor square, page background curve, alive dot) for Display::logo().
with open(os.path.join(OUT, 'inline-mark.txt'), 'w', encoding='utf-8', newline='\n') as f:
    f.write('<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="%g" fill="currentColor"/>'
            '<path d="%s" fill="none" stroke="var(--bg)" stroke-width="%g" stroke-linejoin="miter"/>'
            '<circle cx="%g" cy="%g" r="%g" fill="var(--alive)"/></svg>' % (RX, poly(STEPS_SMALL), STROKE_SMALL, DOT_SMALL[0], DOT_SMALL[1], DOT_SMALL[2]))
print('wrote', len(files) + 2, 'files; units per em', UPM, 'cap height', CAP)
