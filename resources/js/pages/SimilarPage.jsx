import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api';
import { closest, fingerprint, loadEmbedder, toImage } from '../similar';

/**
 * Search with a photo (handwritten point 5): a free model in the visitor's
 * browser compares their photo with every design on sale. The photo is never
 * uploaded anywhere.
 */
export default function SimilarPage() {
    const [index, setIndex] = useState(null);
    const [cad, setCad] = useState([]);
    const [library, setLibrary] = useState([]);
    const [preview, setPreview] = useState(null);
    const [state, setState] = useState('idle'); // idle | working | done | error
    const [error, setError] = useState('');
    const [results, setResults] = useState([]);
    const input = useRef(null);

    useEffect(() => {
        api.get('/similar-index').then(({ data }) => { setIndex(data.items); setCad(data.cad ?? []); }).catch(() => setIndex([]));
        loadEmbedder().catch(() => {}); // warm up while they pick a photo
    }, []);
    useEffect(() => () => preview && URL.revokeObjectURL(preview), [preview]);

    const pick = async (file) => {
        if (!file) return;
        if (!file.type.startsWith('image/')) { setError('Please choose a photo (JPG, PNG or HEIC).'); setState('error'); return; }
        setPreview(URL.createObjectURL(file));
        setState('working'); setError(''); setResults([]); setLibrary([]);
        try {
            const img = await toImage(file);
            const q = await fingerprint(img);
            // First our design library (ready-to-make CAD designs), then pieces on sale.
            // Many solitaires look alike to the model, so these are "possible
            // matches", never claimed as exact.
            // 0.7: a copy of a library picture (resized, cropped, recompressed)
            // scores 0.78-0.89; real photos of other pieces never passed 0.63.
            setLibrary(closest(cad, q, 4).filter((d) => d.score >= 0.7));
            setResults(closest(index ?? [], q, 8));
            setState('done');
        } catch (e) {
            setError('We could not read that photo here. Try a different one, or send it to us with "Make a new design".');
            setState('error');
        }
    };

    const ready = Array.isArray(index);

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-16 md:py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Search with a photo</p>
                <h1 className="font-display text-4xl md:text-5xl">Find designs like yours</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto">
                    Upload a photo of a piece you love and see the closest Clavira designs. Your photo stays on your device.
                </p>
            </section>

            <div className="max-w-6xl mx-auto px-4 lg:px-8 py-12 md:py-16">
                <div
                    className="bg-ivory/90 border border-dashed border-gold/50 rounded-lg p-6 md:p-10 flex flex-col md:flex-row items-center gap-6 md:gap-10"
                    onDragOver={(e) => e.preventDefault()}
                    onDrop={(e) => { e.preventDefault(); pick(e.dataTransfer.files?.[0]); }}
                >
                    <div className="w-40 h-40 shrink-0 rounded bg-white/70 border border-gold/20 overflow-hidden flex items-center justify-center">
                        {preview
                            ? <img src={preview} alt="Your photo" className="w-full h-full object-cover" />
                            : <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.2" className="text-gold-ink/60" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z" /><circle cx="12" cy="13" r="3.5" /></svg>}
                    </div>
                    <div className="text-center md:text-left">
                        <p className="font-display text-2xl mb-2">Choose or take a photo</p>
                        <p className="text-sm text-charcoal/65 mb-5">A clear photo of one piece, filling most of the frame, works best.</p>
                        <input ref={input} id="similar-photo" type="file" accept="image/*" className="sr-only" onChange={(e) => pick(e.target.files?.[0])} />
                        <label htmlFor="similar-photo" className={`btn-gold cursor-pointer ${!ready || state === 'working' ? 'opacity-60 pointer-events-none' : ''}`}>
                            {state === 'working' ? 'Looking…' : preview ? 'Try another photo' : 'Upload a photo'}
                        </label>
                    </div>
                </div>

                <div aria-live="polite" className="mt-10">
                    {state === 'error' && <p className="text-maroon text-center">{error}</p>}
                    {state === 'done' && results.length === 0 && (
                        <p className="text-center text-charcoal/70">No designs to compare with yet. Please try again later.</p>
                    )}
                    {library.length > 0 && (
                        <div className="mb-14">
                            <h2 className="font-display text-2xl md:text-3xl text-center">Possible matches in our design library</h2>
                            <p className="text-center text-sm text-charcoal/65 mt-2 mb-8">Ready-to-make designs that look like your photo. Pick the one you mean and we will quote for it.</p>
                            <ul className="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                                {library.map((d) => (
                                    <li key={d.code} className="bg-white rounded border border-gold/20 overflow-hidden">
                                        <img src={`/${d.image}`} alt={`Design ${d.code}`} loading="lazy" className="w-full aspect-square object-contain bg-white" />
                                        <div className="p-3 text-center">
                                            <p className="font-display text-lg">Design {d.code}</p>
                                            <Link to={`/custom-design?design=${encodeURIComponent(d.code)}`} className="mt-2 inline-block text-[11px] uppercase tracking-[0.18em] text-gold-ink underline underline-offset-2">Get this made</Link>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                    {results.length > 0 && (
                        <>
                            <h2 className="font-display text-2xl md:text-3xl text-center mb-8">{library.length ? 'Similar pieces in our collection' : 'Closest designs'}</h2>
                            <ul className="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                                {results.map((r) => (
                                    <li key={r.slug}>
                                        <Link to={`/product/${r.slug}`} className="group block">
                                            <div className={`aspect-square overflow-hidden rounded ${r.image_on_stage ? 'bg-[#3a1419]' : 'bg-white'}`}>
                                                <img src={`/${r.image}`} alt={r.name} loading="lazy" className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                                            </div>
                                            <p className="mt-3 font-display text-lg leading-snug group-hover:text-gold-ink">{r.name}</p>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                    {(state === 'done' || state === 'error') && (
                        <p className="text-center text-sm text-charcoal/70 mt-10">
                            Not quite it? <Link to="/custom-design" className="text-gold-ink underline underline-offset-2">Send us the photo</Link> and we will make it for you, with a quote.
                        </p>
                    )}
                </div>
            </div>
        </main>
    );
}
