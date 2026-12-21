# Puts each piece on its dark "stage" for the product pages, product cards and
# each category's turning 360° ring, lit like the "Ring in the light" design: a
# soft pool of light behind the piece, a contact shadow, and a faint reflection
# as if it rests on polished stone.
#
#   pip install "rembg[cpu]" pillow numpy
#   python3 scripts/piece-stage.py                  # redo every existing stage image and card
#   python3 scripts/piece-stage.py p48_00.jpg ...   # just these catalog photos (a new product)
#
# For each catalog photo it cuts the piece out of its own background (hands, ears,
# tables and coloured cloths all go) and saves:
#   public/images/stage/<name>.jpg      1000px square: product page, cards, cart
#   public/images/showcase/<name>.jpg   480x624 card: the category page's ring
#
# BACKDROP picks the stage. Change it and run with no names to redo the whole
# set; keep --stage-backdrop in resources/css/app.css in step with it.
#
# With no names it redoes the photos that already have a stage image or a ring
# card, including the hand-picked cards in public/images/showcase/categories/
# (named NN-<catalog name>.jpg). Look at the results, delete any cut-out that came
# out wrong (part of the piece missing, a hand or cloth left in): the site then
# shows the original photo framed on the stage instead, and the ring leaves that
# piece out.
import glob, hashlib, os, sys
import numpy as np
from PIL import Image, ImageDraw, ImageEnhance, ImageFilter
from rembg import remove, new_session

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
SRC = os.path.join(ROOT, 'catalog')
MARBLE = Image.open(os.path.join(ROOT, 'textures', 'rose-marble-wide.jpg')).convert('RGB')

# (light pool at the centre, edge) for the plain backdrops; 'smoked' is the
# site's own rose marble photo, darkened to a deep smoky rose.
BACKDROPS = {
    'smoked': None,
    'wine': ((86, 34, 42), (22, 7, 10)),
    'espresso': ((78, 52, 42), (17, 10, 8)),
    'plum': ((72, 38, 64), (17, 8, 16)),
}
BACKDROP = 'wine'


def light_pool(w, h, centre, edge, cy):
    """A soft oval pool of light around the piece, falling off to the edge colour,
    with a little grain so the gradient doesn't band."""
    y, x = np.mgrid[0:h, 0:w].astype(np.float32)
    d = (np.sqrt(((x - w / 2) / (w * 0.62)) ** 2 + ((y - h * cy) / (h * 0.55)) ** 2).clip(0, 1)) ** 1.4
    img = np.array(centre, np.float32) * (1 - d[..., None]) + np.array(edge, np.float32) * d[..., None]
    img += np.random.default_rng(1).normal(0, 1.6, img.shape)
    return Image.fromarray(img.clip(0, 255).astype(np.uint8))


def smoked_marble(w, h, cy, key):
    """A window of the rose marble (a different one per piece, fixed by the file
    name), darkened and tinted deep rose, lit by the same pool of light."""
    W, H = MARBLE.size
    s = max(w / W, h / H) * 1.2
    m = MARBLE.resize((round(W * s), round(H * s)), Image.LANCZOS)
    d = int(hashlib.md5(key.encode()).hexdigest(), 16)
    x, y = d % max(1, m.width - w), (d // 9973) % max(1, m.height - h)
    m = np.asarray(m.crop((x, y, x + w, y + h))).astype(np.float32) / 255
    m = (m ** 1.6) * np.array([0.42, 0.24, 0.24], np.float32)
    light = np.asarray(light_pool(w, h, (255, 255, 255), (60, 60, 60), cy)).astype(np.float32) / 255
    return Image.fromarray((m * light * 255 * 1.25).clip(0, 255).astype(np.uint8))


def backdrop(w, h, cy, key):
    colours = BACKDROPS[BACKDROP]
    return smoked_marble(w, h, cy, key) if colours is None else light_pool(w, h, *colours, cy)


def enhance(piece):
    """A little more contrast, colour and light, then sharpen (upscaled photos go soft)."""
    rgb, alpha = piece.convert('RGB'), piece.getchannel('A')
    rgb = ImageEnhance.Contrast(rgb).enhance(1.12)
    rgb = ImageEnhance.Color(rgb).enhance(1.08)
    rgb = ImageEnhance.Brightness(rgb).enhance(1.05)
    rgb = rgb.filter(ImageFilter.UnsharpMask(radius=2, percent=70, threshold=2))
    rgb.putalpha(alpha)
    return rgb


def compose(cut, w, h, key, fit=0.66, cy=0.44):
    box = cut.getchannel('A').point(lambda v: 255 if v > 24 else 0).getbbox()
    if not box:
        return None
    piece = enhance(cut.crop(box))
    k = min(w * fit / piece.width, h * fit * 0.86 / piece.height)
    piece = piece.resize((max(1, round(piece.width * k)), max(1, round(piece.height * k))), Image.LANCZOS)
    x, y = (w - piece.width) // 2, round(h * cy - piece.height / 2)
    out = backdrop(w, h, cy, key).convert('RGBA')
    # Reflection on polished stone: the piece flipped below itself, faint, fading out.
    ref = piece.transpose(Image.FLIP_TOP_BOTTOM)
    fade = Image.linear_gradient('L').resize(ref.size).point(lambda v: int(max(0, 255 - v * 3.2) * 0.22))
    alpha = np.asarray(ref.getchannel('A')).astype(np.uint16) * np.asarray(fade) // 255
    ref.putalpha(Image.fromarray(alpha.astype(np.uint8)).filter(ImageFilter.GaussianBlur(1.5)))
    out.alpha_composite(ref, (x, y + piece.height + 2))
    # Soft contact shadow where the piece meets the stone (drawn at quarter size).
    shadow = Image.new('L', (w // 4, h // 4), 0)
    cx, foot = w / 8, (y + piece.height) / 4
    ImageDraw.Draw(shadow).ellipse([cx - piece.width / 9, foot - 4, cx + piece.width / 9, foot + 6], fill=150)
    shadow = shadow.filter(ImageFilter.GaussianBlur(5)).resize((w, h), Image.BILINEAR)
    out = Image.composite(Image.new('RGBA', (w, h), (0, 0, 0, 255)), out, shadow)
    out.alpha_composite(piece, (x, y))
    return out.convert('RGB')


def square(cut, name):
    return compose(cut, 1000, 1000, name)


def card(cut, name):
    return compose(cut, 480, 624, name, fit=0.74)


def jobs(names):
    """(catalog name, output path, maker) for every image to (re)make."""
    out = []
    if names:
        for n in names:
            out += [(n, os.path.join(ROOT, 'stage', n), square), (n, os.path.join(ROOT, 'showcase', n), card)]
        return out
    for p in glob.glob(os.path.join(ROOT, 'stage', '*.jpg')):
        out.append((os.path.basename(p), p, square))
    for p in glob.glob(os.path.join(ROOT, 'showcase', '*.jpg')):
        out.append((os.path.basename(p), p, card))
    for p in glob.glob(os.path.join(ROOT, 'showcase', 'categories', '*', '*.jpg')):
        out.append((os.path.basename(p)[3:], p, card))
    return out


def main(names):
    os.makedirs(os.path.join(ROOT, 'stage'), exist_ok=True)
    session, cuts = new_session('isnet-general-use'), {}
    for name, path, make in sorted(jobs(names)):
        if name not in cuts:
            im = Image.open(os.path.join(SRC, name)).convert('RGB')
            im.thumbnail((1000, 1000))
            cuts[name] = remove(im, session=session, post_process_mask=True)
        result = make(cuts[name], os.path.basename(path))
        if result is None:
            print(f'skip {name}: no piece found')
            continue
        result.save(path, quality=86, optimize=True, progressive=True)
        print(os.path.relpath(path, ROOT))


if __name__ == '__main__':
    main(sys.argv[1:])
