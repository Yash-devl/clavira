// Free "find similar designs": a small image model (MobileNet V3, ~4 MB) that
// runs in the visitor's own browser via MediaPipe. Photos never leave the
// device; only the catalogue's fingerprints come from the server.

// At or above this, a design-library picture counts as the same design.
// Tuned on real CAD renders against photos of the same pieces.
export const EXACT = 0.85;

const MODEL_URL = '/models/embedder/mobilenet_v3_small.tflite';
let embedderPromise = null;

export function loadEmbedder() {
    embedderPromise ??= (async () => {
        const vision = await import('@mediapipe/tasks-vision');
        const fileset = await vision.FilesetResolver.forVisionTasks('/mediapipe/wasm');
        return vision.ImageEmbedder.createFromOptions(fileset, {
            baseOptions: { modelAssetPath: MODEL_URL },
            runningMode: 'IMAGE',
            quantize: true,
            l2Normalize: true,
        });
    })().catch((e) => { embedderPromise = null; throw e; });
    return embedderPromise;
}

/** Load a File or URL into an <img> the model can read. */
export function toImage(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => reject(new Error('Could not read that image.'));
        img.src = typeof src === 'string' ? src : URL.createObjectURL(src);
    });
}

/** Fingerprint of one picture, as base64 (1,024 bytes). */
export async function fingerprint(img) {
    const embedder = await loadEmbedder();
    const bytes = embedder.embed(img).embeddings[0].quantizedEmbedding;
    let s = '';
    for (const b of bytes) s += String.fromCharCode(b);
    return btoa(s);
}

function vec(b64) {
    const raw = atob(b64);
    const v = new Int8Array(raw.length);
    for (let i = 0; i < raw.length; i++) v[i] = (raw.charCodeAt(i) << 24) >> 24;
    return v;
}

export function similarity(a, b) {
    const x = vec(a), y = vec(b);
    let dot = 0, nx = 0, ny = 0;
    for (let i = 0; i < x.length; i++) { dot += x[i] * y[i]; nx += x[i] * x[i]; ny += y[i] * y[i]; }
    return nx && ny ? dot / Math.sqrt(nx * ny) : 0;
}

/** Designs closest to the given fingerprint, best first. */
export function closest(items, query, n = 8) {
    return items.map((it) => ({ ...it, score: similarity(query, it.v) }))
        .sort((a, b) => b.score - a.score).slice(0, n);
}
