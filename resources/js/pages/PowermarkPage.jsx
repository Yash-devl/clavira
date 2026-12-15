import { useEffect } from 'react';
import { Link } from 'react-router-dom';
import Reveal from '../components/Reveal';
import { POWERMARK } from '../data/powermark';

export default function PowermarkPage() {
    // Braces matter: in current Chrome scrollTo returns a Promise, and an effect must
    // return nothing or a cleanup function, or React crashes leaving the page.
    useEffect(() => { window.scrollTo(0, 0); }, []);

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 md:py-24 px-4">
                <p className="eyebrow text-gold-light mb-4">The Range</p>
                <h1 className="font-display text-4xl md:text-6xl">Powermark</h1>
                <p className="text-white/60 mt-5 max-w-xl mx-auto leading-relaxed">
                    Brooches that mark your profession — for the boardroom, the clinic and the courtroom.
                </p>
            </section>

            <section className="max-w-6xl mx-auto px-4 lg:px-8 py-16 md:py-20">
                <div className="grid sm:grid-cols-2 gap-6 md:gap-8">
                    {POWERMARK.map((c, i) => (
                        <Reveal key={c.slug} delay={i * 0.05}>
                            <Link
                                to={`/category/${c.slug}`}
                                className="group relative block bg-charcoal text-white p-8 md:p-10 min-h-[220px] overflow-hidden border border-gold/20 hover:border-gold transition-colors"
                            >
                                <div className="absolute inset-0 bg-[radial-gradient(120%_120%_at_100%_0%,rgba(176,141,87,0.35),transparent_60%)]" />
                                <div className="relative flex flex-col h-full min-h-[156px] justify-end">
                                    <p className="eyebrow text-gold-light mb-3 !text-[10px]">Powermark</p>
                                    <h2 className="font-display text-3xl md:text-4xl leading-tight">{c.label}</h2>
                                    <p className="text-sm text-white/60 mt-2">{c.blurb}</p>
                                    <span className="inline-flex items-center gap-1 text-[11px] uppercase tracking-[0.18em] text-gold-light mt-5 group-hover:gap-2 transition-all">
                                        Shop <span>→</span>
                                    </span>
                                </div>
                            </Link>
                        </Reveal>
                    ))}
                </div>

                <div className="text-center mt-16">
                    <p className="text-sm text-charcoal/70 max-w-md mx-auto">
                        Looking for a brooch for another profession or institution? Our advisors can help.
                    </p>
                    <Link to="/consultation" className="btn-outline inline-block mt-6">Book a Consultation</Link>
                </div>
            </section>
        </main>
    );
}
