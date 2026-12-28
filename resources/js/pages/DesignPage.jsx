import { lazy, Suspense, useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import api from '../api';
import DesignCard from '../components/DesignCard';
import Reveal from '../components/Reveal';

const PieceViewer3D = lazy(() => import('../components/viewer/PieceViewer3D'));

// A made-to-order design from the CAD library: its pictures, a turning 3D view
// of the gold setting where the CAD model is converted, and a quote request.
export default function DesignPage() {
    const { code } = useParams();
    const [params] = useSearchParams();
    const want3d = params.get('view') === '3d';
    const [data, setData] = useState(null);
    const [missing, setMissing] = useState(false);
    const [view, setView] = useState('stage');
    // Close-up: click or tap the picture to magnify it, move to look around.
    const [zoom, setZoom] = useState(null);
    // The full-size picture is fetched only when a close-up is wanted, and shown
    // once it has loaded, so the page never waits on it or flickers.
    const [bigReady, setBigReady] = useState(false);
    const [wantBig, setWantBig] = useState(false);

    useEffect(() => {
        setData(null);
        setMissing(false);
        setZoom(null);
        setBigReady(false);
        setWantBig(false);
        api.get(`/designs/${encodeURIComponent(code)}`)
            .then(({ data }) => {
                setData(data);
                // The picture first (it shows the stones); the 3D model is the gold setting.
                setView(data.design.model && want3d ? '3d' : 'stage');
            })
            .catch(() => setMissing(true));
        window.scrollTo(0, 0);
    }, [code, want3d]);

    if (missing) {
        return (
            <main className="max-w-3xl mx-auto px-4 py-24 text-center">
                <p className="font-display text-2xl text-charcoal/70">This design isn&apos;t in our library.</p>
                <Link to="/custom-design" className="btn-outline inline-block mt-6">Ask us to make a design</Link>
            </main>
        );
    }

    if (!data) {
        return (
            <main className="max-w-7xl mx-auto px-4 py-24">
                <div className="grid lg:grid-cols-2 gap-12">
                    <div className="aspect-square stage-bg animate-pulse" />
                    <div className="space-y-4 pt-8">
                        <div className="h-8 bg-ivory-dark animate-pulse w-2/3" />
                        <div className="h-5 bg-ivory-dark animate-pulse w-1/3" />
                    </div>
                </div>
            </main>
        );
    }

    const { design, category, more } = data;
    const views = [
        ['stage', design.image, design.image_hd, design.image_zoom],
        ...(design.image_alt ? [['render', design.image_alt, design.image_alt_hd]] : []),
    ];
    const current = views.find(([k]) => k === view) ?? views[0];
    const aim = (e) => {
        const r = e.currentTarget.getBoundingClientRect();
        setZoom({ x: ((e.clientX - r.left) / r.width) * 100, y: ((e.clientY - r.top) / r.height) * 100 });
    };
    const quote = `/custom-design?design=${encodeURIComponent(design.code)}`;

    return (
        <main className="max-w-7xl mx-auto px-4 lg:px-8 py-10" data-testid="design-page">
            <nav className="text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mb-8" aria-label="Breadcrumb">
                <Link to="/" className="hover:text-gold">Home</Link>
                {category && (
                    <>
                        <span className="mx-2">/</span>
                        <Link to={`/category/${category.slug}`} className="hover:text-gold">{category.name}</Link>
                    </>
                )}
                <span className="mx-2">/</span>
                <span className="text-charcoal">{design.code}</span>
            </nav>

            <div className="grid lg:grid-cols-2 gap-10 lg:gap-16">
                <div>
                    <div className="piece-stage aspect-square relative" data-testid="piece-stage">
                        {view === '3d' && design.model ? (
                            <Suspense fallback={<div className="absolute inset-0 stage-bg" />}>
                                <PieceViewer3D piece={design.model} name={design.name} />
                            </Suspense>
                        ) : (
                            <div
                                className={`${view === 'stage' ? 'piece-stage__full' : 'piece-stage__photo'} img-zoom live-light piece-closeup ${zoom ? 'is-zoomed' : ''}`}
                                onClick={(e) => { setWantBig(true); if (zoom) setZoom(null); else aim(e); }}
                                onPointerEnter={(e) => e.pointerType === 'mouse' && setWantBig(true)}
                                onPointerMove={(e) => zoom && aim(e)}
                                onPointerLeave={(e) => e.pointerType === 'mouse' && setZoom(null)}
                                data-testid="design-closeup"
                            >
                                <img
                                    src={`/${current[2] || current[1]}`}
                                    data-hd={current[2] ? '' : undefined}
                                    alt={design.name}
                                    width="1800"
                                    height="1800"
                                    fetchPriority="high"
                                    decoding="async"
                                    className="w-full h-full object-cover"
                                    style={zoom ? { transformOrigin: `${zoom.x}% ${zoom.y}%` } : undefined}
                                />
                                {current[3] && wantBig && (
                                    <img
                                        src={`/${current[3]}`}
                                        data-hd=""
                                        alt=""
                                        aria-hidden="true"
                                        decoding="async"
                                        onLoad={() => setBigReady(true)}
                                        className="absolute inset-0 w-full h-full object-cover"
                                        style={{ opacity: zoom && bigReady ? 1 : 0, ...(zoom ? { transformOrigin: `${zoom.x}% ${zoom.y}%` } : {}) }}
                                    />
                                )}
                            </div>
                        )}
                    </div>
                    <div className="flex items-center gap-3 mt-4 flex-wrap">
                        {design.model && (
                            <button
                                type="button"
                                onClick={() => setView('3d')}
                                aria-pressed={view === '3d'}
                                aria-label="View in 3D"
                                data-testid="view-3d"
                                className={`w-20 h-20 border-2 stage-bg flex flex-col items-center justify-center gap-1 text-gold ${view === '3d' ? 'border-gold' : 'border-gold/25'}`}
                            >
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4" aria-hidden="true">
                                    <path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z" />
                                    <path d="M4 7.5l8 4.5 8-4.5M12 12v9" />
                                </svg>
                                <span className="text-[10px] uppercase tracking-[0.18em]">3D</span>
                            </button>
                        )}
                        {views.map(([key, src], i) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => { setView(key); setZoom(null); setBigReady(false); setWantBig(false); }}
                                className={`w-20 h-20 border-2 ${key === 'stage' ? 'stage-bg' : 'piece-thumb'} ${view === key ? 'border-gold' : 'border-gold/25'}`}
                                aria-label={`View picture ${i + 1}`}
                            >
                                <img src={`/${src}`} alt="" className="w-full h-full object-cover" />
                            </button>
                        ))}
                    </div>
                    {design.model && view === '3d' && (
                        <p className="text-xs text-charcoal/60 mt-3">The gold setting from the design&apos;s CAD model. Drag to turn.</p>
                    )}
                    {view !== '3d' && (
                        <p className="text-xs text-charcoal/60 mt-3">{zoom ? 'Move to look around. Tap again to zoom out.' : 'Tap the picture for a close-up.'}</p>
                    )}
                </div>

                <div className="lg:pt-6">
                    <p className="eyebrow text-gold-ink mb-3">Made to order</p>
                    <h1 className="font-display text-3xl md:text-4xl text-charcoal leading-tight">{design.name}</h1>
                    <p className="text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mt-3">Design code {design.code}</p>
                    <p className="font-display italic text-2xl text-gold-ink mt-6">Price on request</p>
                    <p className="text-sm text-charcoal/75 mt-6 leading-relaxed max-w-prose">
                        This design is made to order for you in BIS-hallmarked gold. Tell us the metal colour,
                        purity and size you want, and we&apos;ll send you the weight, the stones and a full
                        price before anything is made.
                    </p>
                    <div className="flex flex-col sm:flex-row gap-3 mt-8">
                        <Link to={quote} className="btn-gold text-center" data-testid="get-this-made">Get this made</Link>
                        <Link to="/consultation" className="btn-outline text-center">Book a consultation</Link>
                    </div>
                    <ul className="mt-10 space-y-3 text-sm text-charcoal/75 border-t border-gold/20 pt-6">
                        <li>BIS-hallmarked gold, in yellow, white or rose.</li>
                        <li>Price confirmed with the gold rate on the day you order.</li>
                        <li>Made by our craftsmen after you approve the quote.</li>
                    </ul>
                </div>
            </div>

            {more?.length > 0 && (
                <section className="mt-20">
                    <h2 className="font-display text-2xl md:text-3xl text-center text-charcoal mb-10">
                        More {category?.name?.toLowerCase() ?? ''} designs
                    </h2>
                    <div className="grid grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
                        {more.map((d, i) => (
                            <Reveal key={d.code} delay={(i % 4) * 0.05} variant="zoom">
                                <DesignCard design={d} />
                            </Reveal>
                        ))}
                    </div>
                </section>
            )}
        </main>
    );
}
