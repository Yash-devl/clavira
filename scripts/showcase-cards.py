# Makes the matching-background photos for each category's turning 360° ring.
#
#   pip install "rembg[cpu]" pillow
#   python3 scripts/showcase-cards.py                 # every photo in public/images/catalog
#   python3 scripts/showcase-cards.py p48_00.jpg ...  # just these (e.g. a new product's photo)
#
# For each catalog photo it cuts the piece out of its own background (hands, ears,
# tables and coloured cloths all go), centres it on the same midnight-navy card with
# a soft shadow, and saves public/images/showcase/<same name>.jpg. The category page
# only puts a piece on the ring when its card exists, so run this for new photos,
# look at the result, then commit public/images/showcase.
#
# A cut-out that looks wrong (part of the piece missing, a hand left in): delete its
# card, and the ring simply leaves that piece out.
import os, sys
from PIL import Image, ImageDraw, ImageEnhance, ImageFilter
from rembg import remove, new_session

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
SRC, OUT = os.path.join(ROOT, 'catalog'), os.path.join(ROOT, 'showcase')
W, H = 480, 624  # 3:4-ish card, well over twice the largest size the ring shows


# Light-to-dark navy, top to bottom, matching the category header behind the ring.
NAVY_TOP, NAVY_MID, NAVY_BOTTOM = (58, 86, 135), (20, 33, 61), (12, 21, 41)


def background():
    """A vertical navy gradient (light at the top, midnight #14213d in the
    middle, deep navy at the foot) with a soft lift behind the piece."""
    col = Image.new('RGB', (1, H))
    for y in range(H):
        t = y / (H - 1)
        a, b, u = (NAVY_TOP, NAVY_MID, t / 0.55) if t < 0.55 else (NAVY_MID, NAVY_BOTTOM, (t - 0.55) / 0.45)
        col.putpixel((0, y), tuple(round(a[i] + (b[i] - a[i]) * u) for i in range(3)))
    base = col.resize((W, H))
    g = Image.new('L', (W, H), 0)
    d = ImageDraw.Draw(g)
    for i in range(60):
        r = 1 - i / 60
        d.ellipse([W / 2 - W * 0.7 * r, H * 0.48 - H * 0.5 * r, W / 2 + W * 0.7 * r, H * 0.48 + H * 0.5 * r], fill=int(110 * i / 60))
    g = g.filter(ImageFilter.GaussianBlur(30))
    return Image.composite(Image.new('RGB', (W, H), (64, 92, 142)), base, g)


def enhance(piece):
    """Lift the piece so it doesn't look washed out on the dark card: a little
    more contrast, colour and light, then sharpen (upscaled photos go soft)."""
    rgb, alpha = piece.convert('RGB'), piece.getchannel('A')
    rgb = ImageEnhance.Contrast(rgb).enhance(1.18)
    rgb = ImageEnhance.Color(rgb).enhance(1.15)
    rgb = ImageEnhance.Brightness(rgb).enhance(1.08)
    rgb = rgb.filter(ImageFilter.UnsharpMask(radius=1.4, percent=130, threshold=2))
    rgb.putalpha(alpha)
    return rgb


def card(cut, bg):
    box = cut.getchannel('A').point(lambda v: 255 if v > 24 else 0).getbbox()
    if not box:
        return None
    piece = cut.crop(box)
    k = min(W * 0.78 / piece.width, H * 0.70 / piece.height)
    piece = enhance(piece.resize((max(1, round(piece.width * k)), max(1, round(piece.height * k))), Image.LANCZOS))
    x, y = (W - piece.width) // 2, (H - piece.height) // 2 - 10
    shadow = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    shadow.paste((0, 0, 0, 140), (x, y + 14), piece.getchannel('A'))
    out = Image.alpha_composite(bg.convert('RGBA'), shadow.filter(ImageFilter.GaussianBlur(14)))
    out.alpha_composite(piece, (x, y))
    return out.convert('RGB')


def main(names):
    os.makedirs(OUT, exist_ok=True)
    session, bg = new_session('isnet-general-use'), background()
    for name in names or sorted(f for f in os.listdir(SRC) if f.lower().endswith(('.jpg', '.jpeg', '.png', '.webp'))):
        im = Image.open(os.path.join(SRC, name)).convert('RGB')
        im.thumbnail((900, 900))
        result = card(remove(im, session=session), bg)
        if result is None:
            print(f'skip {name}: no piece found')
            continue
        result.save(os.path.join(OUT, os.path.splitext(name)[0] + '.jpg'), quality=88, progressive=True)
        print(name)


if __name__ == '__main__':
    main(sys.argv[1:])
