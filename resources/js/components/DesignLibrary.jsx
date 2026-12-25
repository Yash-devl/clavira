import { lazy, Suspense, useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import Reveal from './Reveal';

const PieceViewer3D = lazy(() => import('./viewer/PieceViewer3D'));

// The category's design library: hand-picked CAD designs on the stage, each
// made to order. "View in 3D" turns the design's own CAD model; "Get this made"
// opens a quote request with the design code filled in.
export default function DesignLibrary({ designs, categoryName, focus = false }) {
    const [open, setOpen] = useState(null);
    const ref = useRef(null);

    // Arriving from the home page's library band: go straight to the designs.
    useEffect(() => {
        if (focus && designs?.length) ref.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, [focus, designs]);

    useEffect(() => {
        if (!open) return undefined;
        const onKey = (e) => e.key === 'Escape' && setOpen(null);
        window.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';
        return () => {
            window.removeEventListener('keydown', onKey);
            document.body.style.overflow = '';
        };
    }, [open]);

    if (!designs?.length) return null;

    return (
        <section ref={ref} id="design-library" className="scroll-mt-28 bg-gradient-to-b from-[#2e1016] to-[#16070a] py-14 md:py-20" data-testid="design-library">
            <div className="max-w-7xl mx-auto px-4 lg:px-8">
                <div className="text-center text-white mb-10 md:mb-12">
                    <p className="eyebrow text-gold-light mb-3">Made to order</p>
                    <h2 className="font-display text-3xl md:text-4xl">The {categoryName} Design Library</h2>
                    <p className="text-white/60 text-sm mt-3 max-w-xl mx-auto">
                        Designs from our library, made to order for you in BIS-hallmarked gold.
                        Turn a design in 3D, then ask us to make it.
                    </p>
                </div>
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                    {designs.map((d, i) => (
                        <Reveal key={d.code} delay={(i % 4) * 0.05} variant="zoom">
                            <article className="group border border-gold/25 bg-[#1d0a0e] flex flex-col h-full">
                                <button
                                    type="button"
                                    className="relative block aspect-square overflow-hidden"
                                    onClick={() => d.model && setOpen(d)}
                                    aria-label={d.model ? `View design ${d.code} in 3D` : `Design ${d.code}`}
                                    disabled={!d.model}
                                >
                                    <img
                                        src={`/${d.image}`}
                                        alt={`Design ${d.code}`}
                                        loading="lazy"
                                        className="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    />
                                    {d.model && (
                                        <span className="absolute top-2 right-2 rounded-full border border-gold/60 bg-black/40 px-2.5 py-1 text-[10px] uppercase tracking-[0.18em] text-gold-light">
                                            3D
                                        </span>
                                    )}
                                </button>
                                <div className="px-3 py-3 text-center flex-1 flex flex-col justify-between gap-3">
                                    <p className="text-[11px] uppercase tracking-[0.2em] text-white/70">Design {d.code}</p>
                                    <div className="flex flex-col sm:flex-row gap-2">
                                        {d.model && (
                                            <button
                                                type="button"
                                                onClick={() => setOpen(d)}
                                                className="flex-1 border border-gold/50 text-gold-light text-[10px] uppercase tracking-[0.16em] py-2 hover:bg-gold/10"
                                            >
                                                View in 3D
                                            </button>
                                        )}
                                        <Link
                                            to={`/custom-design?design=${encodeURIComponent(d.code)}`}
                                            className="flex-1 bg-gold text-white text-[10px] uppercase tracking-[0.16em] py-2 hover:bg-gold-ink"
                                        >
                                            Get this made
                                        </Link>
                                    </div>
                                </div>
                            </article>
                        </Reveal>
                    ))}
                </div>
            </div>

            {open && (
                <div
                    className="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-label={`Design ${open.code} in 3D`}
                    onClick={(e) => e.target === e.currentTarget && setOpen(null)}
                >
                    <div className="w-full max-w-xl bg-[#16070a] border border-gold/30">
                        <div className="flex items-center justify-between px-4 py-3 border-b border-gold/20 text-white">
                            <p className="text-[11px] uppercase tracking-[0.2em]">Design {open.code} · 3D</p>
                            <button type="button" onClick={() => setOpen(null)} className="text-white/70 hover:text-white text-xl leading-none" aria-label="Close">×</button>
                        </div>
                        <div className="relative aspect-square">
                            <Suspense fallback={<div className="absolute inset-0 stage-bg" />}>
                                <PieceViewer3D piece={open.model} name={`Design ${open.code}`} />
                            </Suspense>
                        </div>
                        <div className="px-4 py-3 flex flex-col sm:flex-row items-center justify-between gap-3">
                            <p className="text-[11px] text-white/60">The gold setting from the design&apos;s CAD model. Drag to turn.</p>
                            <Link
                                to={`/custom-design?design=${encodeURIComponent(open.code)}`}
                                className="bg-gold text-white text-[10px] uppercase tracking-[0.16em] px-5 py-2 hover:bg-gold-ink"
                            >
                                Get this made
                            </Link>
                        </div>
                    </div>
                </div>
            )}
        </section>
    );
}
