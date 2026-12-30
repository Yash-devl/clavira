# Remakes the hand-picked cards of the category carousel (the turning ring at the
# top of a category page) from the sharp pictures made by scripts/cad-stage.py.
#
#   pip install pillow numpy scipy
#   python3 scripts/showcase-cards.py
#
# For every public/images/showcase/categories/<category>/NN-<code>.jpg whose design
# has a public/images/cad-zoom/<code>.webp it writes NN-<code>-hd.jpg (800x1040) and
# removes the old card. The new name matters: browsers keep old pictures cached.
# The piece is only scaled down, never retouched. The square picture is framed as an
# upright card, and the maroon backdrop is carried on above and below it.
import glob, os, re, sys
import numpy as np
from PIL import Image
from scipy import ndimage

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'images')
CENTRE, EDGE = (86, 34, 42), (22, 7, 10)   # as in cad-stage.py
W, H = 800, 1040                           # twice what a card needs on a sharp phone or laptop


def backdrop(n, y0, y1, noise=1.4):
    """cad-stage.py's backdrop for an n-wide square, for rows y0..y1 (may lie outside it)."""
    y, x = np.mgrid[y0:y1, 0:n].astype(np.float32)
    d = (np.sqrt(((x - n / 2) / (n * 0.62)) ** 2 + ((y - n * 0.44) / (n * 0.55)) ** 2).clip(0, 1)) ** 1.4
    img = np.array(CENTRE, np.float32) * (1 - d[..., None]) + np.array(EDGE, np.float32) * d[..., None]
    return img + np.random.default_rng(2).normal(0, noise, img.shape)


def card(path):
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
    out = out[:, left:left + w].clip(0, 255).astype(np.uint8)
    return Image.fromarray(out).resize((W, H), Image.LANCZOS)


if __name__ == '__main__':
    done = 0
    for old in sorted(glob.glob(os.path.join(ROOT, 'showcase', 'categories', '*', '*.jpg'))):
        base = os.path.basename(old)[:-4]
        code = re.sub(r'-hd$', '', re.sub(r'^\d+-', '', base))
        src = os.path.join(ROOT, 'cad-zoom', code + '.webp')
        if not os.path.isfile(src):
            continue
        new = os.path.join(os.path.dirname(old), re.sub(r'-hd$', '', base) + '-hd.jpg')
        card(src).save(new, quality=88, subsampling=0, optimize=True, progressive=True)
        if new != old:
            os.remove(old)
        done += 1
    print('cards made:', done)
