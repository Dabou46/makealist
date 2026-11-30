"""Génère le logo Make a list dans public/assets/logo/ (lettres de Young Serif vectorisées).

Même démarche que le logo « Make a broc » (dépôt brocante, tools/logo/build.py) : un mot-marque en capitales
Young Serif dont les deux A sont dessinés. Ici, chaque A est une étiquette cadeau en kraft, pointe en haut,
avec son œillet ; la barre du A est une coche tracée au stylo bleu (« c'est sur la liste »).
Les deux étiquettes pendent à une ficelle tendue au-dessus du mot.

Variantes :
  makealist.svg        ficelle simple (toutes les pages)
  makealist-noel.svg   ficelle avec houx et boule (uniquement dans un événement de type Noël)
  makealist-court.svg  sans ficelle, pour les petites tailles (pied de page, e-mails)
  icone.svg            une étiquette seule (favicon)

À lancer en local après une modification : pip install fonttools brotli, puis python3 tools/logo/build.py.
Les fichiers générés ne se modifient pas à la main.
"""
import os
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen

REPO = os.path.abspath(os.path.dirname(__file__) + '/../..')
OUT = REPO + '/public/assets/logo/'
font = TTFont(REPO + '/public/assets/fonts/young-serif-400.woff2')
cmap, gs, hmtx = font.getBestCmap(), font.getGlyphSet(), font['hmtx']

S = 0.1        # taille de police 100 (1000 unités par em)
LS = 3         # espacement des lettres
B = 150        # ligne de base
CAP = 75       # hauteur des capitales (750 unités × S)
INK = '#1b2130'
BLUE = '#2b47a3'
KRAFT, KRAFT_DARK, KRAFT_LIGHT = '#c99f73', '#9c7449', '#dcb88f'
TWINE = '#8a6a48'


def glyph(ch, x):
    name = cmap[ord(ch)]
    pen = SVGPathPen(gs)
    gs[name].draw(TransformPen(pen, (S, 0, 0, -S, x, B)))
    return pen.getCommands(), hmtx[name][0] * S


def tag(x, w, n):
    """Étiquette kraft en forme de A : pointe en haut, œillet, coche bleue à la place de la barre."""
    top, shoulder, bottom = B - CAP - 6, B - CAP + 22, B
    cx = x + w / 2
    body = (f'M{cx:.1f} {top} L{x + w:.1f} {shoulder} L{x + w:.1f} {bottom - 4} Q{x + w:.1f} {bottom} {x + w - 4:.1f} {bottom} '
            f'L{x + 4:.1f} {bottom} Q{x:.1f} {bottom} {x:.1f} {bottom - 4} L{x:.1f} {shoulder} Z')
    ey = top + 15
    tick = f'M{x + w * .22:.1f} {B - 30} L{x + w * .42:.1f} {B - 15} L{x + w * .8:.1f} {B - 50}'
    return (f'<defs><linearGradient id="kr{n}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{KRAFT_LIGHT}"/>'
            f'<stop offset="1" stop-color="{KRAFT}"/></linearGradient></defs>'
            f'<path d="{body}" fill="#000" opacity=".14" transform="translate(1.5 2.5)"/>'
            f'<path d="{body}" fill="url(#kr{n})"/>'
            f'<path d="{body}" fill="none" stroke="{KRAFT_DARK}" stroke-width="1.2" stroke-linejoin="round"/>'
            f'<circle cx="{cx:.1f}" cy="{ey}" r="5.4" fill="#fbf6ec" stroke="{KRAFT_DARK}" stroke-width="2.2"/>'
            f'<path d="{tick}" fill="none" stroke="{BLUE}" stroke-width="7.5" stroke-linecap="round" stroke-linejoin="round"/>'), (cx, ey)


def wordmark(variant):
    x, paths, tags = 4, [], []
    for part in ['M', 'A', 'KE', ' ', 'A', ' ', 'LIST']:
        if part == 'A':
            w = 60
            svg, eye = tag(x + 3, w, len(tags))
            paths.append(svg); tags.append(eye); x += w + 6 + LS
        elif part == ' ':
            x += 24
        else:
            for ch in part:
                d, adv = glyph(ch, x)
                paths.append(f'<path d="{d}" fill="{INK}"/>'); x += adv + LS
    width = x - LS + 4
    body = ''.join(paths)
    top = B - CAP - 10
    if variant != 'court':
        # Ficelle au-dessus du mot, légèrement détendue, et deux brins qui descendent vers les œillets.
        ty = B - CAP - 44
        twine = f'M2 {ty + 6} C {width * .3:.1f} {ty + 22}, {width * .7:.1f} {ty + 22}, {width - 2:.1f} {ty + 2}'

        def y_at(px):  # hauteur approximative de la ficelle à l'abscisse px (pour y accrocher les brins)
            t = px / width
            return (1 - t) ** 3 * (ty + 6) + 3 * (1 - t) ** 2 * t * (ty + 22) + 3 * (1 - t) * t * t * (ty + 22) + t ** 3 * (ty + 2)
        strands = ''.join(f'<path d="M{cx:.1f} {y_at(cx):.1f} L{cx:.1f} {ey - 3}" stroke="{TWINE}" stroke-width="2" stroke-linecap="round"/>'
                          f'<path d="M{cx - 3:.1f} {ey - 6} q3 9 6 0" fill="none" stroke="{TWINE}" stroke-width="2"/>' for cx, ey in tags)
        deco = ''
        if variant == 'noel':
            # Houx (trois feuilles, baies rouges) sur la ficelle, entre les deux étiquettes, et une boule qui pend au bout.
            hx = (tags[0][0] + tags[1][0]) / 2
            hy = y_at(hx)
            leaf = 'M0 0 C 6 -9, 18 -10, 26 -4 C 22 -2, 22 2, 25 4 C 17 9, 6 8, 0 0 Z'
            deco += (f'<g transform="translate({hx:.1f} {hy:.1f})">'
                     f'<path d="{leaf}" fill="#2f6b4f" transform="rotate(-24) translate(2 0)"/>'
                     f'<path d="{leaf}" fill="#245a41" transform="scale(-1 1) rotate(-20) translate(2 0)"/>'
                     f'<path d="{leaf}" fill="#3b7d5c" transform="rotate(70) translate(2 0) scale(.8)"/>'
                     f'<circle cx="-3" cy="2" r="4.6" fill="#c8372d"/><circle cx="4" cy="3" r="4.6" fill="#b52f26"/><circle cx="0.5" cy="-4" r="4.2" fill="#d6453a"/>'
                     f'<circle cx="-4.4" cy=".6" r="1.3" fill="#fff" opacity=".55"/></g>')
            bx = width * .955
            by = y_at(bx)
            deco += (f'<path d="M{bx:.1f} {by:.1f} V{by + 6:.1f}" stroke="{TWINE}" stroke-width="1.6"/>'
                     f'<rect x="{bx - 3.5:.1f}" y="{by + 5:.1f}" width="7" height="5" rx="1" fill="#b8913c"/>'
                     f'<circle cx="{bx:.1f}" cy="{by + 18:.1f}" r="10" fill="#c8372d"/>'
                     f'<path d="M{bx - 9.5:.1f} {by + 16:.1f} q9.5 5 19 0" stroke="#f1c75b" stroke-width="2" fill="none"/>'
                     f'<circle cx="{bx - 4:.1f}" cy="{by + 14:.1f}" r="2.4" fill="#fff" opacity=".5"/>')
        body = (f'<path d="{twine}" fill="none" stroke="{TWINE}" stroke-width="2.4" stroke-linecap="round"/>'
                f'<path d="{twine}" fill="none" stroke="#fff" stroke-opacity=".25" stroke-width=".8" stroke-dasharray="3 4"/>'
                + strands + deco + body)
        top = ty - 6
    h = B + 6 - top
    if variant == 'noel':
        h = max(h, B + 6 - top)
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 {top:.0f} {width:.0f} {h:.0f}" width="{width:.0f}" height="{h:.0f}" '
            f'role="img" aria-label="Make a list"><title>Make a list</title>{body}</svg>\n')


def icon():
    # Une étiquette seule, un peu penchée, sur fond papier.
    svg, _ = tag(0, 60, 'i')
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64">'
            '<rect width="64" height="64" rx="14" fill="#f4f0e8"/>'
            f'<g transform="translate(32 33) rotate(-8) scale(.68) translate(-30 {-(B - CAP / 2) + 3})">{svg}</g></svg>\n')


os.makedirs(OUT, exist_ok=True)
for variant, name in [('simple', 'makealist'), ('noel', 'makealist-noel'), ('court', 'makealist-court')]:
    open(OUT + name + '.svg', 'w').write(wordmark(variant))
open(OUT + 'icone.svg', 'w').write(icon())
print(sorted(os.listdir(OUT)))
