# Puts each piece on the rose marble (the site's own background photo) for the
# product pages, product cards and each category's turning 360° ring.
#
#   pip install "rembg[cpu]" pillow
#   python3 scripts/marble-pieces.py                  # redo every existing marble image and card
#   python3 scripts/marble-pieces.py p48_00.jpg ...   # just these catalog photos (a new product)
#
# For each catalog photo it cuts the piece out of its own background (hands, ears,
# tables and coloured cloths all go), centres it on a window of
# public/images/textures/rose-marble-wide.jpg with a soft warm shadow, and saves:
#   public/images/marble/<name>.jpg     1000px square: product page, cards, cart
#   public/images/showcase/<name>.jpg   480x624 card: the category page's ring
# Each piece gets its own window of the marble (picked from its file name), so a
# row of cards reads as one slab rather than the same tile repeated.
#
# With no names it redoes the photos that already have a marble image or a ring
# card, including the hand-picked cards in public/images/showcase/categories/
# (named NN-<catalog name>.jpg). Look at the results, delete any cut-out that came
# out wrong (part of the piece missing, a hand left in): the site then shows the
# original photo framed on marble instead, and the ring leaves that piece out.
import glob, hashlib, os, sys
from PIL import Image, ImageEnhance, ImageFilter
from rembg import remove, new_session

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
SRC = os.path.join(ROOT, 'catalog')
MARBLE = Image.open(os.path.join(ROOT, 'textures', 'rose-marble-wide.jpg')).convert('RGB')


def marble_window(w, h, key):
    """A w x h window of the marble photo, scaled up a little so there is room
    to move, at an offset fixed by the file name."""
    W, H = MARBLE.size
    s = max(w / W, h / H) * 1.35
    m = MARBLE.resize((round(W * s), round(H * s)), Image.LANCZOS)
    d = int(hashlib.md5(key.encode()).hexdigest(), 16)
    x, y = d % max(1, m.width - w), (d // 9973) % max(1, m.height - h)
    return m.crop((x, y, x + w, y + h))


def enhance(piece):
    """A little more contrast, colour and bite (upscaled photos go soft)."""
    rgb, alpha = piece.convert('RGB'), piece.getchannel('A')
    rgb = ImageEnhance.Contrast(rgb).enhance(1.12)
    rgb = ImageEnhance.Color(rgb).enhance(1.08)
    rgb = rgb.filter(ImageFilter.UnsharpMask(radius=2, percent=60, threshold=2))
    rgb.putalpha(alpha)
    return rgb


def compose(cut, w, h, fit_w, fit_h, centre_y, key):
    box = cut.getchannel('A').point(lambda v: 255 if v > 24 else 0).getbbox()
    if not box:
        return None
    piece = enhance(cut.crop(box))
    k = min(w * fit_w / piece.width, h * fit_h / piece.height)
    piece = piece.resize((max(1, round(piece.width * k)), max(1, round(piece.height * k))), Image.LANCZOS)
    bg = marble_window(w, h, key)
    x, y = (w - piece.width) // 2, round(h * centre_y - piece.height / 2)
    # Soft drop shadow: the piece's outline, blurred at quarter size, in a warm
    # brown that sits in the marble rather than grey on top of it.
    shadow = Image.new('L', (w, h), 0)
    shadow.paste(piece.getchannel('A'), (x, y + round(h * 0.022)))
    small = shadow.resize((w // 4, h // 4)).filter(ImageFilter.GaussianBlur(max(2, w // 90)))
    shadow = small.resize((w, h), Image.BILINEAR).point(lambda v: int(v * 0.42))
    bg = Image.composite(Image.new('RGB', (w, h), (92, 58, 52)), bg, shadow)
    bg.paste(piece, (x, y), piece)
    return bg


def square(cut, name):
    return compose(cut, 1000, 1000, 0.74, 0.74, 0.48, name)


def card(cut, name):
    return compose(cut, 480, 624, 0.78, 0.68, 0.47, name)


def jobs(names):
    """(catalog name, output path, maker) for every image to (re)make."""
    out = []
    if names:
        for n in names:
            out += [(n, os.path.join(ROOT, 'marble', n), square), (n, os.path.join(ROOT, 'showcase', n), card)]
        return out
    for p in glob.glob(os.path.join(ROOT, 'marble', '*.jpg')):
        out.append((os.path.basename(p), p, square))
    for p in glob.glob(os.path.join(ROOT, 'showcase', '*.jpg')):
        out.append((os.path.basename(p), p, card))
    for p in glob.glob(os.path.join(ROOT, 'showcase', 'categories', '*', '*.jpg')):
        out.append((os.path.basename(p)[3:], p, card))
    return out


def main(names):
    os.makedirs(os.path.join(ROOT, 'marble'), exist_ok=True)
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
