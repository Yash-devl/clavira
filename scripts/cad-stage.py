# Remakes the CAD design pictures on the maroon stage from the supplier's large
# original renders, sharp enough for phones and Retina screens.
#
#   pip install "rembg[cpu]" pillow numpy scipy
#   python3 scripts/cad-stage.py <folder of originals> [CODE ...]
#
# The folder holds <code>.webp/.png renders with a transparent background (the
# originals are 2,600 px), or <code>.jpg renders on white, which get cut out.
# With no codes it does every file in the folder. For each design it saves:
#   public/images/cad-stage/<code>.jpg   1000 px: listing cards and the category ring
#   public/images/cad-hd/<code>.webp     1600 px: the design page
#   public/images/cad-zoom/<code>.webp   2600 px: the design page's close-up zoom
#   public/images/cad-hd/<code>-render.webp  1600 px: the original render on white, sharper
#
# The piece is cut from the white with rembg, the white that bleeds into its edges
# is taken back out (so there's no pale fringe on the dark stage), the brightest
# highlights are rolled off a little so stones keep their facets, and the piece
# sits in a soft pool of light with a faint reflection, matching
# --stage-backdrop in resources/css/app.css and scripts/piece-stage.py.
import os, sys, glob
import numpy as np
from PIL import Image, ImageFilter, ImageOps
from scipy import ndimage
from rembg import remove, new_session

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
CENTRE, EDGE = (86, 34, 42), (22, 7, 10)   # the 'wine' backdrop
SIZES = (('cad-stage', 1000, 'jpg'), ('cad-hd', 1600, 'webp'), ('cad-zoom', 2600, 'webp'))
WORK = 2600                                  # working canvas, px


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
    # Roll off the top highlights so white stones keep their facets.
    knee = 205.0
    hi = rgb > knee
    rgb[hi] = knee + (255 - knee) * np.tanh((rgb[hi] - knee) / (255 - knee) * 1.15) * 0.86
    return rgb, a


def stage(path, session):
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
        far = ndimage.distance_transform_edt(~solid) > max(3, a.shape[0] / 600)
        pale = (rgb.min(axis=2) > 120) & (rgb.max(axis=2) - rgb.min(axis=2) < 24)
        haze = far & pale & (a < 0.95)
        a = np.where(haze, 0, a)
        knee = 205.0
        hi = rgb > knee
        rgb[hi] = knee + (255 - knee) * np.tanh((rgb[hi] - knee) / (255 - knee) * 1.15) * 0.86
    else:
        rgb, a = cut(im.convert('RGB'), session)
    ys, xs = np.where(a > 0.1)
    if len(xs) == 0:
        raise ValueError('nothing cut out')
    x0, x1, y0, y1 = xs.min(), xs.max() + 1, ys.min(), ys.max() + 1
    H0, W0 = a.shape
    edge = max(2, H0 // 400)
    # A piece the render cuts off (a necklace chain running out of frame) must
    # run off our picture too, not stop in a hard line in mid-air.
    top, bottom = y0 <= edge, y1 >= H0 - edge
    left, right = x0 <= edge, x1 >= W0 - edge
    rgb, a = rgb[y0:y1, x0:x1], a[y0:y1, x0:x1]
    h, w = a.shape
    s = min(WORK * 0.86 / w, WORK * 0.80 / h)
    pw, ph = max(1, round(w * s)), max(1, round(h * s))
    piece = Image.fromarray(rgb.astype(np.uint8)).resize((pw, ph), Image.LANCZOS)
    alpha = Image.fromarray((a * 255).astype(np.uint8)).resize((pw, ph), Image.LANCZOS)

    canvas = backdrop(WORK)
    if top or bottom:
        s = min(WORK * 0.86 / w, WORK * 0.90 / h)
        pw, ph = max(1, round(w * s)), max(1, round(h * s))
        piece = Image.fromarray(rgb.astype(np.uint8)).resize((pw, ph), Image.LANCZOS)
        alpha = Image.fromarray((a * 255).astype(np.uint8)).resize((pw, ph), Image.LANCZOS)
    px, py = (WORK - pw) // 2, int(WORK * 0.47 - ph / 2)
    if top:
        py = 0
    elif bottom:
        py = WORK - ph
    if left and right:
        s = WORK / w
        pw, ph = WORK, max(1, round(h * s))
        piece = Image.fromarray(rgb.astype(np.uint8)).resize((pw, ph), Image.LANCZOS)
        alpha = Image.fromarray((a * 255).astype(np.uint8)).resize((pw, ph), Image.LANCZOS)
        px, py = 0, (0 if top else WORK - ph if bottom else int(WORK * 0.47 - ph / 2))
    elif left:
        px = 0
    elif right:
        px = WORK - pw
    # Soft contact shadow under the piece.
    sh = np.zeros((WORK, WORK), np.float32)
    sh_img = Image.fromarray(np.zeros((WORK, WORK), np.uint8))
    sh_img.paste(alpha.resize((pw, max(1, ph // 8))), (px, py + ph - ph // 16))
    sh = np.asarray(sh_img.filter(ImageFilter.GaussianBlur(WORK / 70)), np.float32) / 255 * 0.55
    canvas *= (1 - sh[..., None])
    # Faint reflection, fading downwards.
    refl_h = min(ph // 3, WORK - (py + ph))
    if refl_h > 4:
        r = np.asarray(piece.transpose(Image.FLIP_TOP_BOTTOM), np.float32)[:refl_h]
        ra = np.asarray(alpha.transpose(Image.FLIP_TOP_BOTTOM), np.float32)[:refl_h] / 255
        ra *= np.linspace(0.16, 0, refl_h)[:, None]
        reg = canvas[py + ph:py + ph + refl_h, px:px + pw]
        reg[:] = reg * (1 - ra[..., None]) + r * ra[..., None]
    reg = canvas[py:py + ph, px:px + pw]
    pa = np.asarray(alpha, np.float32)[..., None] / 255
    reg[:] = reg * (1 - pa) + np.asarray(piece, np.float32) * pa
    if top or bottom or left or right:
        print('  runs off the frame:', ''.join(k for k, v in (('T', top), ('B', bottom), ('L', left), ('R', right)) if v))
    return Image.fromarray(canvas.clip(0, 255).astype(np.uint8))


def main():
    folder, codes = sys.argv[1], sys.argv[2:]
    exts = ('.webp', '.png', '.jpg', '.jpeg')
    every = sorted(f for f in glob.glob(os.path.join(folder, '*')) if f.lower().endswith(exts))
    files = [f for f in every if os.path.splitext(os.path.basename(f))[0] in codes] if codes else every
    session = new_session('isnet-general-use')
    for d, _, _ in SIZES:
        os.makedirs(os.path.join(ROOT, d), exist_ok=True)
    for f in files:
        code = os.path.splitext(os.path.basename(f))[0]
        try:
            img = stage(f, session)
        except Exception as e:
            print('skip', code, e)
            continue
        for d, n, ext in SIZES:
            out = img if n == WORK else img.resize((n, n), Image.LANCZOS).filter(ImageFilter.UnsharpMask(radius=0.8, percent=40, threshold=2))
            out.save(os.path.join(ROOT, d, f'{code}.{ext}'), quality=92, **({'method': 6} if ext == 'webp' else {'optimize': True, 'progressive': True}))
        src = ImageOps.exif_transpose(Image.open(f)).convert('RGBA')
        white = Image.new('RGBA', src.size, 'white')
        src = Image.alpha_composite(white, src).convert('RGB')
        src.thumbnail((1600, 1600), Image.LANCZOS)
        src.save(os.path.join(ROOT, 'cad-hd', f'{code}-render.webp'), quality=88, method=6)
        print('ok', code)


if __name__ == '__main__':
    main()
