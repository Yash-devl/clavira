import { useEffect, useState } from 'react';
import api from '../api';

// Bank and store offers (website plan task 23). Each shows its dates and
// terms, and disappears on its own once it ends.
export default function OffersPage() {
    const [offers, setOffers] = useState(null);

    useEffect(() => {
        window.scrollTo(0, 0);
        api.get('/offers').then(({ data }) => setOffers(data.offers)).catch(() => setOffers([]));
    }, []);

    const date = (d) => new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Clavira</p>
                <h1 className="font-display text-4xl md:text-5xl">Offers</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto">Bank and store offers running now, with their dates and terms.</p>
            </section>
            <section className="max-w-4xl mx-auto px-4 py-16">
                {offers === null ? (
                    <div className="h-40 bg-ivory-dark animate-pulse" />
                ) : offers.length === 0 ? (
                    <p className="text-center font-display text-xl text-charcoal/60 py-10">No offers are running right now. Do look again soon.</p>
                ) : (
                    <div className="grid md:grid-cols-2 gap-6">
                        {offers.map((o) => (
                            <article key={o.id} className="border border-gold/30 bg-white/75 p-7">
                                {o.bank && <p className="eyebrow text-gold-ink mb-2">{o.bank}</p>}
                                <h2 className="font-display text-2xl">{o.title}</h2>
                                {o.description && <p className="text-charcoal/70 mt-3 leading-relaxed">{o.description}</p>}
                                {o.code && <p className="mt-4 text-sm">Code <span className="font-mono border border-dashed border-gold px-2 py-0.5">{o.code}</span></p>}
                                <p className="text-[11px] uppercase tracking-[0.16em] text-charcoal/60 mt-4">{date(o.starts_on)} – {date(o.ends_on)}</p>
                                <details className="mt-3 text-sm text-charcoal/70">
                                    <summary className="cursor-pointer text-gold-ink">Terms</summary>
                                    <p className="mt-2 whitespace-pre-line leading-relaxed">{o.terms}</p>
                                </details>
                            </article>
                        ))}
                    </div>
                )}
            </section>
        </main>
    );
}
