# Remakes the CAD design pictures on the maroon stage from the supplier's large
# original renders, sharp enough for phones and Retina screens.
#
#   pip install "rembg[cpu]" pillow numpy scipy
#   python3 scripts/cad-stage.py <folder of originals> [CODE ...]
#
# The folder holds <code>.webp/.png renders with a transparent background (the
# originals are 2,600 px), or <code>.jpg renders on white, which get cut out.
# With no codes it does every file in the folder. For each design it saves:
#   public/images/cad-stage/<code>.jpg   800 px: the category ring, link previews
#   public/images/cad-card/<code>.webp   1200 px: category and shop lists
#   public/images/cad-hd/<code>.webp     1800 px: the design page
#   public/images/cad-zoom/<code>.webp   2600 px: the close-up zoom
# (sizes Vikash chose, 28 Dec). CAD_BACKGROUND=white puts them on white instead.
#   public/images/cad-hd/<code>-render.webp  1600 px: the original render on white, sharper
#
# The piece is cut from the white with rembg, the white that bleeds into its edges
# is taken back out (so there's no pale fringe on the dark stage), the render's
# pale floor shadow is removed, and the piece, otherwise exactly as rendered,
# sits in a soft pool of light with a faint reflection, matching
# --stage-backdrop in resources/css/app.css and scripts/piece-stage.py.
import os, sys, glob
import numpy as np
from PIL import Image, ImageFilter, ImageOps
from scipy import ndimage
from rembg import remove, new_session

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
CENTRE, EDGE = (86, 34, 42), (22, 7, 10)   # the 'wine' backdrop
# (folder, long side or None for full size, format, quality). Only the size
# changes between them: the piece itself is never retouched.
SIZES = (
    ('cad-stage', 800, 'jpg', 85),    # JPEG copy for the category ring and link previews
    ('cad-card', 1200, 'webp', 85),   # category and shop lists
    ('cad-hd', 1800, 'webp', 88),     # design page
    ('cad-zoom', 2600, 'webp', 90),   # close-up zoom, loaded only on tap
)
# 'maroon' (the site's stage) or 'white': plain white, keeping the render's own
# soft floor shadow, as the renders were lit for.
BACKGROUND = os.environ.get('CAD_BACKGROUND', 'maroon')


def backdrop(n):
    y, x = np.mgrid[0:n, 0:n].astype(np.float32)
    d = (np.sqrt(((x - n / 2) / (n * 0.62)) ** 2 + ((y - n * 0.44) / (n * 0.55)) ** 2).clip(0, 1)) ** 1.4
    img = np.array(CENTRE, np.float32) * (1 - d[..., None]) + np.array(EDGE, np.float32) * d[..., None]
    img += np.random.default_rng(1).normal(0, 1.4, img.shape)
    return img


def cut(src, session):
    """Piece as float RGB plus alpha, white removed from the edge pixels."""
    a = np.asarray(remove(src, session=session, only_mask=True), np.float32) / 255
    # Drop the faint grey floor shadow rembg sometimes keeps, firm up the edge.
    a = ((a - 0.06) / 0.88).clip(0, 1)
    rgb = np.asarray(src, np.float32)
    # rembg keeps the white seen through a ring's hole or between links. Flat,
    # near-white patches of real size are background; stones are never flat.
    flat = (rgb.min(axis=2) > 246) & (ndimage.uniform_filter(rgb.std(axis=2) + np.abs(ndimage.laplace(rgb.mean(axis=2))), 7) < 2.5)
    flat = ndimage.binary_opening(flat, iterations=2)
    lab, n = ndimage.label(flat)
    if n:
        sizes = ndimage.sum(flat, lab, range(1, n + 1))
        bg = np.isin(lab, 1 + np.nonzero(sizes > flat.size * 0.002)[0])
        # Grow it over the pale, colourless rim (shading, JPEG noise) round the hole.
        whiteish = (rgb.min(axis=2) > 226) & (rgb.max(axis=2) - rgb.min(axis=2) < 16)
        bg = ndimage.binary_dilation(bg, iterations=max(3, a.shape[0] // 120), mask=whiteish | bg)
        bg = ndimage.binary_dilation(bg, iterations=1)
        soft = ndimage.gaussian_filter(bg.astype(np.float32), 1.2)
        a = a * (1 - soft)
    safe = np.maximum(a, 0.05)[..., None]
    rgb = ((rgb - (1 - a[..., None]) * 255) / safe).clip(0, 255)
    return rgb, a


# Sparkle: the renders are lit for a white page, so on dark maroon the stones go
# grey and flat. Levels: 0 off, 1 natural, 2 medium, 3 strong.
SPARKLE = 0   # Vikash: the piece stays exactly as in the original
_LV = {1: (0.5, 1.08, 0.025, 4), 2: (0.85, 1.15, 0.04, 8), 3: (1.25, 1.24, 0.055, 13)}


def sparkle(rgb, a, level):
    """Deeper facets, whiter stones and richer gold, then a few star glints on
    the brightest facets. Returns new rgb and a list of glint points."""
    if not level:
        return rgb, []
    clar, gold_sat, cool, n_glint = _LV[level]
    sc = a.shape[0] / 2600
    lum = rgb.mean(axis=2)
    sat = rgb.max(axis=2) - rgb.min(axis=2)
    solid = a > 0.5
    stone = solid & (sat < 22)
    # Local contrast between facets (a wide unsharp on luminance), stones most.
    blur = ndimage.gaussian_filter(lum, 4 * sc + 1)
    detail = lum - blur
    w = np.where(stone, 1.0, 0.45)[..., None] * solid[..., None]
    out = rgb + clar * detail[..., None] * w
    # Stones: cooler, whiter, darker darks and brighter lights (soft S-curve).
    x = (out / 255).clip(0, 1)
    curve = x + clar * 0.35 * (x - 0.5) * (1 - np.abs(2 * x - 1))
    out = np.where(stone[..., None], curve * 255, out)
    out[..., 2] = np.where(stone, out[..., 2] + cool * 255 * x[..., 2] ** 2, out[..., 2])
    out[..., 0] = np.where(stone, out[..., 0] - cool * 0.4 * 255 * x[..., 0] ** 2, out[..., 0])
    # Gold: richer colour, deeper shading.
    gold = solid & ~stone
    g = out.mean(axis=2, keepdims=True)
    out = np.where(gold[..., None], g + (out - g) * gold_sat, out)
    out = out.clip(0, 255)
    # Glints: the brightest, well-separated points on the stones.
    pts = []
    inner = ndimage.binary_erosion(stone, iterations=int(8 * sc) + 2) & ndimage.binary_erosion(solid, iterations=int(14 * sc) + 3)
    L = ndimage.gaussian_filter(out.mean(axis=2), 1.5 * sc + 0.5) * inner
    peak = (L == ndimage.maximum_filter(L, size=int(60 * sc) + 5)) & (L > np.percentile(L[inner], 99.0) if inner.any() else False)
    ys, xs = np.nonzero(peak)
    order = np.argsort(-L[ys, xs])
    for i in order:
        if len(pts) >= n_glint:
            break
        y, x = ys[i], xs[i]
        if all((y - py) ** 2 + (x - px) ** 2 > (150 * sc) ** 2 for py, px in pts):
            pts.append((y, x))
    return out, pts


def draw_glints(canvas, pts, ox, oy, level, sc):
    """Small four-point stars, added as light (no haze around them)."""
    if not pts:
        return
    size = int((34 + 16 * level) * sc) + 8
    yy, xx = np.mgrid[-size:size + 1, -size:size + 1].astype(np.float32)
    r = np.sqrt(xx ** 2 + yy ** 2) + 1e-3
    thin = 1.6 * sc + 0.7
    rays = np.exp(-(xx / thin) ** 2) * np.exp(-np.abs(yy) / (size * 0.35)) + np.exp(-(yy / thin) ** 2) * np.exp(-np.abs(xx) / (size * 0.35))
    diag = (np.exp(-((xx - yy) / (thin * 1.4)) ** 2) + np.exp(-((xx + yy) / (thin * 1.4)) ** 2)) * np.exp(-r / (size * 0.18)) * 0.45
    core = np.exp(-(r / (4.0 * sc + 1.0)) ** 2)
    star = ((rays + diag) * 0.9 + core).clip(0, 1) * (0.7 + 0.1 * level)
    H, W = canvas.shape[:2]
    for y, x in pts:
        cy, cx = oy + y, ox + x
        y0, y1, x0, x1 = max(0, cy - size), min(H, cy + size + 1), max(0, cx - size), min(W, cx + size + 1)
        st = star[y0 - (cy - size):y1 - (cy - size), x0 - (cx - size):x1 - (cx - size)]
        tint = np.array([250, 252, 255], np.float32)
        reg = canvas[y0:y1, x0:x1]
        reg[:] = reg + (tint - reg) * st[..., None]


def stage(path, session, level=None):
    level = SPARKLE if level is None else level
    im = ImageOps.exif_transpose(Image.open(path))
    if im.mode in ('RGBA', 'LA', 'PA') or 'transparency' in im.info:
        # The supplier's own transparent render: its alpha is exact, use it as is.
        im = im.convert('RGBA')
        px = np.asarray(im, np.float32)
        rgb, a = px[..., :3].copy(), px[..., 3] / 255
        # Most renders carry a soft, see-through white floor shadow that reads as
        # a pale haze on maroon. It's the pale, colourless, part-transparent area
        # away from the solid piece: take it out, keep the piece's own soft edges.
        solid = a > 0.95
        sat = rgb.max(axis=2) - rgb.min(axis=2)
        far = ndimage.distance_transform_edt(~solid) > max(3, a.shape[0] / 600)
        pale = (rgb.min(axis=2) > 120) & (sat < 24)
        haze = far & pale & (a < 0.95)
        # The darker contact shadow hugging the underside: see-through, colourless
        # and open to the empty background (a stone's own see-through pixels are
        # walled in by metal). Keep the piece's 2 px anti-aliased edge.
        semi = (a > 0) & (a < 0.95) & (sat < 24) & (ndimage.distance_transform_edt(~solid) > 2)
        lab, n = ndimage.label(semi)
        if n:
            open_bg = ndimage.binary_dilation(a == 0)
            touching = np.unique(lab[open_bg & semi])
            haze |= np.isin(lab, touching[touching > 0])
        if BACKGROUND != 'white':
            a = np.where(haze, 0, a)
        else:
            # The render's floor shadow has stair-stepped edges that show on
            # white. Soften the shadow alone; the piece is left as it is.
            near = ndimage.distance_transform_edt(~solid) <= 2
            shadow = (a > 0) & (a < 0.95) & (sat < 24) & ~near
            sig = max(2.0, a.shape[0] / 300)
            wgt = ndimage.gaussian_filter(shadow.astype(np.float32), sig)
            sa = ndimage.gaussian_filter(np.where(shadow, a, 0), sig)
            sp = ndimage.gaussian_filter(np.where(shadow, a, 0)[..., None] * rgb, (sig, sig, 0))
            soft = ~near & ~solid & (wgt > 0.001)
            a_new = np.where(soft, sa, a)
            col = np.where(soft[..., None], sp / np.maximum(sa, 1e-4)[..., None], rgb)
            rgb, a = np.where(soft[..., None], col, rgb), a_new
            # Where the render's frame cut its shadow off, fade the shadow out
            # before that edge instead of stopping in a straight line.
            H, W = a.shape
            yy, xx = np.mgrid[0:H, 0:W]
            dist = np.minimum.reduce([yy, H - 1 - yy, xx, W - 1 - xx]).astype(np.float32)
            ramp = (dist / (0.16 * H)).clip(0, 1) ** 1.5
            a = np.where(~solid & ~near, a * ramp, a)
            # The faintest wash of the render's floor plane has a square edge of
            # its own; below about 5% it adds nothing but that edge.
            a = np.where(~solid & ~near, ((a - 0.05) / 0.95).clip(0, 1), a)
    else:
        rgb, a = cut(im.convert('RGB'), session)
    # On white the render's own soft shadow stays, so keep all of it (cropping at
    # a threshold would leave the faint edge of its box showing).
    ys, xs = np.where(a > (0 if BACKGROUND == 'white' else 0.1))
    if len(xs) == 0:
        raise ValueError('nothing cut out')
    x0, x1, y0, y1 = xs.min(), xs.max() + 1, ys.min(), ys.max() + 1
    H0, W0 = a.shape
    edge = max(2, H0 // 400)
    # A piece the render cuts off (a necklace chain running out of frame) must
    # run off our picture too, not stop in a hard line in mid-air.
    # Judge that on the solid piece, not on a soft shadow reaching the edge.
    sy, sx = np.where(a > 0.6)
    top, bottom = sy.min() <= edge, sy.max() + 1 >= H0 - edge
    left, right = sx.min() <= edge, sx.max() + 1 >= W0 - edge
    rgb, a = rgb[y0:y1, x0:x1], a[y0:y1, x0:x1]
    rgb, glints = sparkle(rgb, a, level)
    h, w = a.shape
    # The piece keeps its own pixels at their own size: the canvas is sized
    # round it (no scaling), so only the backdrop, shadow and reflection are added.
    if left and right:
        N = w
    elif top or bottom:
        N = int(np.ceil(max(w / 0.86, h / 0.90)))
    else:
        N = int(np.ceil(max(w / 0.84, h / 0.72)))
    piece = Image.fromarray(np.rint(rgb).clip(0, 255).astype(np.uint8))
    alpha = Image.fromarray(np.rint(a * 255).astype(np.uint8))
    pw, ph = w, h
    white = BACKGROUND == 'white'
    canvas = np.full((N, N, 3), 255, np.float32) if white else backdrop(N)
    # A little low of centre, leaving room over the piece for the card's
    # "Made to order" label.
    px, py = (N - pw) // 2, int(N * 0.55 - ph / 2)
    if top:
        py = 0
    elif bottom:
        py = N - ph
    if left and not right:
        px = 0
    elif right and not left:
        px = N - pw
    py = max(0, min(py, N - ph))
    # Soft contact shadow under the piece (on white the render's own stays).
    sh_img = Image.fromarray(np.zeros((N, N), np.uint8))
    sh_img.paste(alpha.resize((pw, max(1, ph // 8))), (px, py + ph - ph // 16))
    sh = np.asarray(sh_img.filter(ImageFilter.GaussianBlur(N / 70)), np.float32) / 255 * 0.55
    if not white:
        canvas *= (1 - sh[..., None])
    # Faint reflection, fading downwards (maroon only).
    refl_h = 0 if white else min(ph // 3, N - (py + ph))
    if refl_h > 4:
        r = np.asarray(piece.transpose(Image.FLIP_TOP_BOTTOM), np.float32)[:refl_h]
        ra = np.asarray(alpha.transpose(Image.FLIP_TOP_BOTTOM), np.float32)[:refl_h] / 255
        ra *= np.linspace(0.16, 0, refl_h)[:, None]
        reg = canvas[py + ph:py + ph + refl_h, px:px + pw]
        reg[:] = reg * (1 - ra[..., None]) + r * ra[..., None]
    reg = canvas[py:py + ph, px:px + pw]
    pa = np.asarray(alpha, np.float32)[..., None] / 255
    reg[:] = reg * (1 - pa) + np.asarray(piece, np.float32) * pa
    draw_glints(canvas, glints, px, py, level, max(N, 1) / 2600)
    if top or bottom or left or right:
        print('  runs off the frame:', ''.join(k for k, v in (('T', top), ('B', bottom), ('L', left), ('R', right)) if v))
    return Image.fromarray(canvas.clip(0, 255).astype(np.uint8))


def main():
    folder, codes = sys.argv[1], sys.argv[2:]
    exts = ('.webp', '.png', '.jpg', '.jpeg')
    every = sorted(f for f in glob.glob(os.path.join(folder, '*')) if f.lower().endswith(exts))
    files = [f for f in every if os.path.splitext(os.path.basename(f))[0] in codes] if codes else every
    session = new_session('isnet-general-use')
    for d, *_ in SIZES:
        os.makedirs(os.path.join(ROOT, d), exist_ok=True)
    for f in files:
        code = os.path.splitext(os.path.basename(f))[0]
        try:
            img = stage(f, session)
        except Exception as e:
            print('skip', code, e)
            continue
        for d, n, ext, q in SIZES:
            out = img if not n or n >= img.width else img.resize((n, n), Image.LANCZOS)
            out.save(os.path.join(ROOT, d, f'{code}.{ext}'), quality=q, **({'method': 6} if ext == 'webp' else {'optimize': True, 'progressive': True}))
        src = ImageOps.exif_transpose(Image.open(f)).convert('RGBA')
        white = Image.new('RGBA', src.size, 'white')
        src = Image.alpha_composite(white, src).convert('RGB')
        src.thumbnail((1600, 1600), Image.LANCZOS)
        src.save(os.path.join(ROOT, 'cad-hd', f'{code}-render.webp'), quality=88, method=6)
        print('ok', code)


if __name__ == '__main__':
    main()
