import { useCallback, useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import api from '../api';
import ProductCard from '../components/ProductCard';
import Reveal from '../components/Reveal';
import { ShowcaseRing, ShowcaseRingSpace, ShowcaseVideo } from '../components/CategoryShowcase';
import LoadMore, { useLoadMore } from '../components/LoadMore';

const SORTS = [
    ['featured', 'Featured'],
    ['price_asc', 'Price: Low to High'],
    ['price_desc', 'Price: High to Low'],
    ['newest', 'Newest'],
];

const DIAMOND_FILTERS = [
    ['', 'All'],
    ['lab_grown', 'Lab-Grown'],
    ['natural', 'Natural'],
    ['polki', 'Polki'],
];

export default function CategoryPage() {
    const { slug } = useParams();
    const [params, setParams] = useSearchParams();
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);

    const sort = params.get('sort') ?? 'featured';
    const diamond = params.get('diamond_type') ?? '';
    const jadau = params.get('jadau') ?? '';
    const metal = params.get('metal') ?? '';
    const purity = params.get('purity') ?? '';
    const minPrice = params.get('min_price') ?? '';
    const maxPrice = params.get('max_price') ?? '';
    const query = useCallback((page) => api.get(`/categories/${slug}`, {
        params: {
            sort,
            diamond_type: diamond || undefined,
            jadau: jadau || undefined,
            metal: metal || undefined,
            purity: purity || undefined,
            min_price: minPrice || undefined,
            max_price: maxPrice || undefined,
            page,
        },
    }).then(({ data }) => data), [slug, sort, diamond, jadau, metal, purity, minPrice, maxPrice]);

    useEffect(() => {
        setLoading(true);
        query(1)
            .then((d) => setData(d))
            .finally(() => setLoading(false));
        window.scrollTo(0, 0);
    }, [query]);

    const setParam = (key, value) => {
        const next = new URLSearchParams(params);
        value ? next.set(key, value) : next.delete(key);
        next.delete('page');
        setParams(next);
    };

    const products = data?.products;
    // Products first, then every made-to-order CAD design of the category,
    // 24 more at a time as the shopper scrolls.
    const list = useLoadMore(data, query);
    const { items } = list;
    // On a category opened straight from a link, the page itself carries the
    // ring's photos (window.__CLAVIRA.showcase), so the ring draws while the
    // category's data is still on its way.
    // Its name and tagline come with them, so the title doesn't push the ring
    // down when the data lands.
    const early = window.__CLAVIRA?.showcase?.slug === slug ? window.__CLAVIRA.showcase : null;
    const showcase = data?.showcase ?? (early ? { images: early.images } : {});
    const category = data?.category ?? early;
    const heading = (
        <div className="relative text-center text-white px-4">
            <p className="eyebrow text-gold-light mb-3">Clavira Collections</p>
            <h1 className="font-display text-4xl md:text-5xl min-h-[1.2em]">{category?.name ?? ''}</h1>
            {category?.tagline && (
                <p className="text-white/60 text-sm tracking-[0.15em] uppercase mt-3">{category.tagline}</p>
            )}
        </div>
    );
    // An empty result with no filters means the category itself has no pieces yet.
    const filtered = Boolean(diamond || jadau || metal || purity || minPrice || maxPrice);

    return (
        <main>
            {/* Category hero, the same maroon stage on every category (it matches the
                pieces' backdrop, --stage-backdrop in app.css): the
                category's video if it has one, else its pieces turning on a 360°
                ring, else just its name (a category with one piece or none). */}
            {showcase.video ? (
                <section className="relative h-64 md:h-80 bg-[#22090e] flex items-center justify-center overflow-hidden">
                    <ShowcaseVideo video={showcase.video} />
                    {heading}
                </section>
            ) : (
                <section className={`relative bg-gradient-to-b from-[#6b2a34] via-[#2e1016] to-[#16070a] overflow-hidden ${!data || showcase.images?.length ? 'pt-10 md:pt-14 pb-6 md:pb-8' : 'py-20 md:py-24'}`}>
                    <div aria-hidden="true" className="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_70%,rgba(184,150,90,0.18)_0%,rgba(26,23,20,0)_60%)]" />
                    {heading}
                    {!data && !showcase.images?.length && (
                        <div className="relative mt-6 md:mt-8"><ShowcaseRingSpace /></div>
                    )}
                    {showcase.images?.length > 0 && (
                        <div className="relative mt-6 md:mt-8">
                            <ShowcaseRing images={showcase.images} />
                        </div>
                    )}
                </section>
            )}

            <section className="max-w-7xl mx-auto px-4 lg:px-8 py-10">
                {/* Filter bar */}
                <div className="flex flex-wrap items-center justify-between gap-4 border-b border-gold/20 pb-5 mb-10">
                    <div className="flex flex-wrap items-center gap-2">
                        {DIAMOND_FILTERS.map(([value, label]) => (
                            <button
                                key={value}
                                onClick={() => setParam('diamond_type', value)}
                                className={`text-[11px] uppercase tracking-[0.18em] px-4 py-2 border transition-colors ${
                                    diamond === value
                                        ? 'border-gold bg-gold text-white'
                                        : 'border-gold/30 text-charcoal/70 hover:border-gold'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                    <label className="flex items-center gap-3 text-[11px] uppercase tracking-[0.18em] text-charcoal/60">
                        Sort
                        <select
                            value={sort}
                            onChange={(e) => setParam('sort', e.target.value)}
                            className="border border-gold/30 bg-transparent px-3 py-2 text-charcoal"
                        >
                            {SORTS.map(([value, label]) => (
                                <option key={value} value={value}>{label}</option>
                            ))}
                        </select>
                    </label>
                </div>

                {/* Grid */}
                {loading ? (
                    <div className="grid grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
                        {/* Mirrors the real tile's full height — image + text block
                            + CTA — so the loaded grid doesn't jump. */}
                        {Array.from({ length: 8 }).map((_, i) => (
                            <div key={i} className="bg-white border border-gold/15">
                                <div className="aspect-square bg-ivory-dark animate-pulse" />
                                <div className="px-3 pt-4 pb-3 space-y-2">
                                    <div className="h-2.5 bg-ivory-dark animate-pulse w-1/2 mx-auto" />
                                    <div className="h-4 bg-ivory-dark animate-pulse w-4/5 mx-auto" />
                                    <div className="h-4 bg-ivory-dark animate-pulse w-1/3 mx-auto" />
                                </div>
                                <div className="px-3 pb-3">
                                    <div className="h-9 bg-ivory-dark animate-pulse" />
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <>
                        <div className="grid grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
                            {items.map((p, i) => (
                                <Reveal key={p.id} delay={(i % 4) * 0.05} variant="zoom">
                                    <ProductCard product={p} />
                                </Reveal>
                            ))}
                        </div>
                        {products && items.length === 0 && (
                            filtered ? (
                                <p className="text-center py-20 font-display text-xl text-charcoal/60">
                                    No pieces match these filters yet.
                                </p>
                            ) : (
                                <div className="text-center py-20">
                                    <p className="font-display text-2xl text-charcoal/70">New pieces arriving soon.</p>
                                    <p className="text-sm text-charcoal/60 mt-3">
                                        Looking for something now? Our advisors can help.
                                    </p>
                                    <Link to="/consultation" className="btn-outline inline-block mt-6">Book a Consultation</Link>
                                </div>
                            )
                        )}
                        <LoadMore state={list} />
                    </>
                )}
            </section>
        </main>
    );
}
