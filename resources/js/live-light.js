/**
 * Live light on every piece, the "Ring in the light" look done on photos.
 *
 * A real 3D model needs a model per piece, and most pieces only have a
 * photograph. What a photograph CAN do is catch a light that moves: this
 * module follows the pointer over any `.live-light` element and hands its
 * position to CSS (--lx / --ly, 0..1), which draws a soft spotlight and a
 * glint over the piece and tips it a few degrees towards the viewer. When
 * nothing is hovering, CSS runs a slow glint sweep on its own.
 *
 * One delegated listener for the whole page, so cards rendered later (search,
 * filters, carousels) light up with no wiring.
 */
const SELECTOR = '.live-light';

let current = null;
let frame = 0;
let pending = null;

function apply() {
    frame = 0;
    if (!pending) return;
    const { el, x, y } = pending;
    pending = null;
    const r = el.getBoundingClientRect();
    if (!r.width || !r.height) return;
    const lx = Math.min(1, Math.max(0, (x - r.left) / r.width));
    const ly = Math.min(1, Math.max(0, (y - r.top) / r.height));
    el.style.setProperty('--lx', lx.toFixed(3));
    el.style.setProperty('--ly', ly.toFixed(3));
}

function leave(el) {
    el.classList.remove('is-lit');
    el.style.removeProperty('--lx');
    el.style.removeProperty('--ly');
}

function onMove(e) {
    if (e.pointerType === 'touch') return;
    const el = e.target instanceof Element ? e.target.closest(SELECTOR) : null;
    if (el !== current) {
        if (current) leave(current);
        current = el;
        if (el) el.classList.add('is-lit');
    }
    if (!el) return;
    pending = { el, x: e.clientX, y: e.clientY };
    if (!frame) frame = requestAnimationFrame(apply);
}

export function startLiveLight() {
    if (typeof window === 'undefined') return;
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    document.addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('pointerleave', () => { if (current) leave(current); current = null; });
}
