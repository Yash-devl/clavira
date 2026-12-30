# Remakes the hand-picked cards of the category carousel (the turning ring at the
# top of a category page) from the sharp pictures made by scripts/cad-stage.py.
#
#   pip install pillow numpy scipy
#   python3 scripts/showcase-cards.py
#
# For every public/images/showcase/categories/<category>/NN-<code>.jpg whose design
# has a public/images/cad-zoom/<code>.webp it writes two cards:
#   showcase/categories/<category>/NN-<code>-hd.jpg       800x1040, shown first, and on phones
#   showcase/categories-big/<category>/NN-<code>-hd.webp  up to 2000x2600, for larger screens
# and removes the old card. The new name matters: browsers keep old pictures cached.
# The piece is only scaled down, never retouched or enlarged. The square picture is
# framed as an upright card, and the maroon backdrop is carried on above and below it.
import glob, os, re
from concurrent.futures import ProcessPoolExecutor

import numpy as np
from PIL import Image
from scipy import ndimage

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
CENTRE, EDGE = (86, 34, 42), (22, 7, 10)   # as in cad-stage.py
W, H = 2000, 2600                          # the big card, or smaller where the design's own picture is
SW, SH = 800, 1040                         # the card phones use, and the first one shown everywhere

# The ring used to dim its cards in the browser (to 84%). These gains, measured against
# the old cards at the size they have on screen, keep each category as bright as it was.
PIECE_GAIN = {'rings': 0.89, 'earrings': 0.895, 'bracelets': 0.925, 'necklaces': 0.94, 'pendants': 0.945}
BACKDROP_GAIN = 0.84


def tone(img, gain):
    lum = img.mean(axis=2, keepdims=True)
    t = ((lum - 60) / 60).clip(0, 1)
    t = t * t * (3 - 2 * t)
    return img * (BACKDROP_GAIN + (gain - BACKDROP_GAIN) * t)


def backdrop(n, y0, y1, noise=1.4):
    """cad-stage.py's backdrop for an n-wide square, for rows y0..y1 (may lie outside it)."""
    y, x = np.mgrid[y0:y1, 0:n].astype(np.float32)
    d = (np.sqrt(((x - n / 2) / (n * 0.62)) ** 2 + ((y - n * 0.44) / (n * 0.55)) ** 2).clip(0, 1)) ** 1.4
    img = np.array(CENTRE, np.float32) * (1 - d[..., None]) + np.array(EDGE, np.float32) * d[..., None]
    return img + np.random.default_rng(2).normal(0, noise, img.shape)


def card(path, gain):
    a = np.asarray(Image.open(path).convert('RGB'), np.float32)
    n = a.shape[0]
    lit = ndimage.uniform_filter((a - backdrop(n, 0, n, 0)).mean(axis=2), 3) > 45
    ys, xs = np.where(ndimage.binary_opening(lit, iterations=1) if n > 1400 else lit)
    x0, x1, y0, y1 = xs.min(), xs.max(), ys.min(), ys.max()
    if y0 <= n * 0.01:                     # a chain that runs off the top must still do so
        w = int(n * W / H); top = 0
    else:
        w = int(min(n, max((x1 - x0) / 0.84, (y1 - y0) / 0.62 * W / H)))
        top = int((y0 + y1) / 2 - 0.50 * w * H / W)
    h = int(round(w * H / W))
    left = int(min(max((x0 + x1) / 2 - w / 2, 0), n - w))
    out = backdrop(n, top, top + h)
    s0, s1 = max(0, top), min(n, top + h)
    out[s0 - top:s1 - top] = a[s0:s1]
    # Blend the first rows either side of the join, so compression leaves no line.
    for join, inside in ((0 - top, 1), (n - top, -1)):
        if 0 < join < h:
            k = max(4, n // 60)
            for i in range(k):
                r = join + i if inside == 1 else join - 1 - i
                t = i / k
                out[r] = out[r] * t + backdrop(n, r + top, r + top + 1)[0] * (1 - t)
    out = tone(out[:, left:left + w], gain).clip(0, 255).astype(np.uint8)
    return Image.fromarray(out)


def make(old):
    base = re.sub(r'-hd$', '', os.path.basename(old)[:-4])
    category = os.path.basename(os.path.dirname(old))
    src = os.path.join(ROOT, 'cad-zoom', re.sub(r'^\d+-', '', base) + '.webp')
    if not os.path.isfile(src):
        return 0
    big = card(src, PIECE_GAIN.get(category, 0.92))
    if big.height > H:
        big = big.resize((W, H), Image.LANCZOS)
    out = os.path.join(ROOT, 'showcase', 'categories-big', category)
    os.makedirs(out, exist_ok=True)
    big.save(os.path.join(out, base + '-hd.webp'), quality=88, method=4)
    new = os.path.join(os.path.dirname(old), base + '-hd.jpg')
    big.resize((SW, SH), Image.LANCZOS).save(new, quality=88, subsampling=0, optimize=True, progressive=True)
    if new != old:
        os.remove(old)
    return 1


if __name__ == '__main__':
    files = sorted(glob.glob(os.path.join(ROOT, 'showcase', 'categories', '*', '*.jpg')))
    with ProcessPoolExecutor(4) as pool:
        print('cards made:', sum(pool.map(make, files)))
