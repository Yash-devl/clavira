import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import api from '../api';

// "Make a new design" (website plan task 17) and "Jewellery makeover"
// (task 24). Staff cost the request in the pricing engine and send a quote.
const COPY = {
    custom: {
        eyebrow: 'Live design check', title: 'Make a New Design',
        intro: 'Couldn’t find it in our catalogue? Tell us what you have in mind and add a photo if you have one. We will cost it at today’s rate and send you a quote, with how long it is valid.',
        button: 'Send for a quote',
    },
    makeover: {
        eyebrow: 'Atelier services', title: 'Jewellery Makeover',
        intro: 'Turn an old piece into something you will wear again. Send photos of the jewellery and tell us what you would like it to become; we will quote for the remodel, crediting your gold at its tested value.',
        button: 'Request a makeover quote',
    },
};

const TYPES = ['Ring', 'Earrings', 'Pendant', 'Necklace', 'Bangle', 'Bracelet', 'Mangalsutra', 'Chain', 'Brooch', 'Other'];

export default function DesignRequestPage({ kind = 'custom' }) {
    const copy = COPY[kind];
    const blank = { name: '', email: '', phone: '', jewellery_type: '', metal: '', purity: '', approx_weight_g: '', diamond_origin: '', diamond_size: '', budget: '', details: '' };
    // "Get this made" from a photo-search match in the design library.
    const [params] = useSearchParams();
    const design = (params.get('design') ?? '').replace(/[^A-Za-z0-9_-]/g, '').slice(0, 60);
    const [form, setForm] = useState(design && kind === 'custom'
        ? { ...blank, details: `Please quote for design ${design} from your design library (found with Search with a photo).` }
        : blank);
    const [photos, setPhotos] = useState([]);
    const [busy, setBusy] = useState(false);
    const [msg, setMsg] = useState('');
    const [error, setError] = useState('');

    useEffect(() => { window.scrollTo(0, 0); setMsg(''); }, [kind]);

    const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true); setError('');
        const fd = new FormData();
        fd.append('kind', kind);
        Object.entries(form).forEach(([k, v]) => v !== '' && fd.append(k, v));
        photos.forEach((p) => fd.append('photos[]', p));
        try {
            const { data } = await api.post('/design-requests', fd);
            setMsg(data.message);
            setForm(blank); setPhotos([]);
        } catch (err) {
            const res = err.response?.data;
            setError(res?.errors ? Object.values(res.errors)[0][0] : 'Something went wrong. Please try again.');
        } finally {
            setBusy(false);
        }
    };

    const input = 'w-full mt-2 border border-gold/30 focus:border-gold px-4 py-3 bg-white';
    const label = 'text-[11px] uppercase tracking-[0.18em] text-charcoal/60';

    return (
        <main>
            <section className="bg-gradient-to-b from-[#6b2a34] via-[#2e1016] to-[#16070a] text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">{copy.eyebrow}</p>
                <h1 className="font-display text-4xl md:text-5xl">{copy.title}</h1>
                <p className="text-white/65 mt-5 max-w-2xl mx-auto leading-relaxed">{copy.intro}</p>
                {kind === 'custom' && (
                    <p className="text-white/55 text-xs uppercase tracking-[0.18em] mt-6">
                        First, <Link to="/search" className="underline underline-offset-4 text-gold-light">search our designs</Link> by code, range, metal, stone or budget
                    </p>
                )}
            </section>

            <section className="py-16 px-4">
                <div className="max-w-2xl mx-auto">
                    {msg ? (
                        <div className="text-center border border-gold/30 bg-white/70 p-12">
                            <h2 className="font-display text-2xl">Request received</h2>
                            <p className="text-charcoal/70 mt-3">{msg}</p>
                        </div>
                    ) : (
                        <form onSubmit={submit} className="border border-gold/25 bg-white/70 p-6 md:p-10 space-y-5">
                            <div className="grid sm:grid-cols-2 gap-5">
                                <label className="block"><span className={label}>Name *</span><input required value={form.name} onChange={set('name')} className={input} /></label>
                                <label className="block"><span className={label}>Mobile *</span><input required type="tel" value={form.phone} onChange={set('phone')} className={input} /></label>
                            </div>
                            <label className="block"><span className={label}>Email *</span><input required type="email" value={form.email} onChange={set('email')} className={input} /></label>

                            <div className="grid sm:grid-cols-3 gap-5">
                                <label className="block"><span className={label}>{kind === 'makeover' ? 'Make it into' : 'Type'}</span>
                                    <select value={form.jewellery_type} onChange={set('jewellery_type')} className={input}>
                                        <option value="">Choose…</option>{TYPES.map((t) => <option key={t}>{t}</option>)}
                                    </select>
                                </label>
                                <label className="block"><span className={label}>Metal</span>
                                    <select value={form.metal} onChange={set('metal')} className={input}>
                                        <option value="">Choose…</option>
                                        <option value="yellow">Yellow gold</option><option value="white">White gold</option>
                                        <option value="rose">Rose gold</option><option value="silver">Silver</option>
                                    </select>
                                </label>
                                <label className="block"><span className={label}>Purity</span>
                                    <select value={form.purity} onChange={set('purity')} className={input}>
                                        <option value="">Choose…</option>{[14, 18, 22, 24].map((p) => <option key={p} value={p}>{p}kt</option>)}
                                    </select>
                                </label>
                            </div>

                            <div className="grid sm:grid-cols-3 gap-5">
                                <label className="block"><span className={label}>Approx. weight (g)</span><input type="number" min="0" step="0.1" value={form.approx_weight_g} onChange={set('approx_weight_g')} className={input} /></label>
                                <label className="block"><span className={label}>Diamonds</span>
                                    <select value={form.diamond_origin} onChange={set('diamond_origin')} className={input}>
                                        <option value="">Choose…</option><option value="lab_grown">Lab-grown</option><option value="natural">Natural</option><option value="none">No diamonds</option>
                                    </select>
                                </label>
                                <label className="block"><span className={label}>Diamond size</span><input placeholder="e.g. 1 ct centre" value={form.diamond_size} onChange={set('diamond_size')} className={input} /></label>
                            </div>

                            <label className="block"><span className={label}>Budget (₹)</span><input type="number" min="0" step="1000" value={form.budget} onChange={set('budget')} className={input} /></label>

                            <label className="block"><span className={label}>{kind === 'makeover' ? 'Your piece, and what you would like *' : 'Anything else'}</span>
                                <textarea rows="4" required={kind === 'makeover'} value={form.details} onChange={set('details')} className={input}
                                    placeholder={kind === 'makeover' ? 'e.g. My old 22kt chain, about 20 g, made into a pair of earrings' : 'Occasion, size, a date you need it by…'} />
                            </label>

                            <div>
                                <span className={label}>Photos (up to 4)</span>
                                <div className="mt-2 flex flex-wrap items-center gap-3">
                                    <label className="btn-outline !py-2.5 !px-5 cursor-pointer">
                                        Add photos
                                        <input type="file" accept="image/*" multiple className="hidden"
                                            onChange={(e) => setPhotos((p) => [...p, ...Array.from(e.target.files)].slice(0, 4))} />
                                    </label>
                                    {photos.map((p, i) => (
                                        <button type="button" key={i} onClick={() => setPhotos((ps) => ps.filter((_, j) => j !== i))} title="Remove">
                                            <img src={URL.createObjectURL(p)} alt="" className="w-14 h-14 object-cover border border-gold/30" />
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {error && <p className="text-sm text-maroon">{error}</p>}
                            <button type="submit" disabled={busy} className="btn-gold w-full">{busy ? 'Sending…' : copy.button}</button>
                            <p className="text-[11px] text-center text-charcoal/60">
                                A photo can’t show weight, purity or diamond quality, so the quote is confirmed after we see the piece or finalise the design.
                            </p>
                        </form>
                    )}
                </div>
            </section>
        </main>
    );
}
