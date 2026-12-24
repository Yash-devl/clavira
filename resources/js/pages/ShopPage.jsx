import { useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import api from '../api';
import ProductCard from '../components/ProductCard';
import Reveal from '../components/Reveal';

// One listing page for everything that isn't a single category (website plan
// tasks 13, 16 and 22). Each route passes a preset: fixed filters plus its
// own heading. Pages fill themselves from product data.
export const PRESETS = {
    all: { eyebrow: 'Clavira', title: 'All Jewellery', fixed: {} },
    new: {
        eyebrow: 'Just In', title: 'New Arrivals', fixed: { new: '' },
        intro: 'The latest pieces from every category, newest first.',
        empty: 'Nothing new in the last couple of months. Do look again soon.',
    },
    men: {
        eyebrow: 'For Him', title: "Men's Jewellery", fixed: { gender: 'men' },
        intro: 'Rings, chains, kadas and brooches made for men, across every Clavira range.',
        empty: "Our men's pieces are being photographed and will appear here shortly.",
    },
    bridal: {
        eyebrow: 'The Wedding', title: 'Bridal Jewellery', fixed: { collection: 'bridal-edit' },
        intro: 'Necklaces, sets and solitaires for the bride and the days around the wedding.',
    },
    coloured: {
        eyebrow: 'Fancy Colour', title: 'Coloured Diamonds', fixed: { stone: 'coloured' },
        intro: 'Diamonds in pink, yellow and blue: certified, and rarer than white.',
        empty: 'Our first coloured-diamond pieces are on their way. Ask us about a commission in the meantime.',
    },
    search: { eyebrow: 'Search', title: 'Search', fixed: {} },
    range: { eyebrow: 'The Clavira Ranges', title: '', fixed: {} },
};

const STONES = [['', 'All'], ['lab_grown', 'Lab-Grown'], ['natural', 'Natural'], ['polki', 'Polki']]; // plain gold stays reachable via the footer's Plain Gold link and metal filters
const METALS = [['', 'Any metal'], ['yellow', 'Yellow gold'], ['white', 'White gold'], ['rose', 'Rose gold'], ['silver', 'Silver']];
const PURITIES = [['', 'Any purity'], ['14', '14kt'], ['18', '18kt'], ['22', '22kt']];
const BUDGETS = [
    ['', 'Any budget'], ['0-50000', 'Under ₹50,000'], ['50000-100000', '₹50,000 – ₹1 lakh'],
    ['100000-200000', '₹1 – 2 lakh'], ['200000-500000', '₹2 – 5 lakh'], ['500000-', 'Above ₹5 lakh'],
];
const SORTS = [['featured', 'Featured'], ['newest', 'Newest'], ['price_asc', 'Price: Low to High'], ['price_desc', 'Price: High to Low']];

export default function ShopPage({ preset = 'all' }) {
    const { slug } = useParams();
    const [params, setParams] = useSearchParams();
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [missing, setMissing] = useState(false);
    const conf = PRESETS[preset] ?? PRESETS.all;

    const q = params.get('q') ?? '';
    const stone = params.get('stone') ?? '';
    const metal = params.get('metal') ?? '';
    const purity = params.get('purity') ?? '';
    const budget = params.get('budget') ?? '';
    const sort = params.get('sort') ?? (preset === 'new' ? 'newest' : 'featured');
    const page = params.get('page') ?? '1';
    // Category comes from links (footer "Popular collections", guides); the
    // page has no category picker of its own.
    const category = params.get('category') ?? '';

    useEffect(() => {
        if (preset === 'search' && q.trim().length < 2) {
            setData(null);
            setLoading(false);
            return;
        }
        const [min, max] = budget.split('-');
        setLoading(true);
        setMissing(false);
        api.get('/shop', {
            params: {
                ...conf.fixed,
                ...(preset === 'range' ? { range: slug } : {}),
                q: q || undefined, stone: stone || undefined, metal: metal || undefined,
                purity: purity || undefined, category: category || undefined, min_price: min || undefined, max_price: max || undefined,
                sort, page,
            },
        })
            .then(({ data }) => setData(data))
            .catch((err) => err.response?.status === 404 && setMissing(true))
            .finally(() => setLoading(false));
        window.scrollTo(0, 0);
    }, [preset, slug, q, stone, metal, purity, category, budget, sort, page]); // eslint-disable-line react-hooks/exhaustive-deps

    const setParam = (key, value) => {
        const next = new URLSearchParams(params);
        value ? next.set(key, value) : next.delete(key);
        next.delete('page');
        setParams(next);
    };

    if (missing) {
        return (
            <main className="max-w-3xl mx-auto px-4 py-32 text-center">
                <h1 className="font-display text-3xl">This range is not open yet</h1>
                <Link to="/shop" className="btn-outline mt-8 inline-block">See all jewellery</Link>
            </main>
        );
    }

    const products = data?.products;
    const total = products?.total ?? 0;
    const title = preset === 'range' ? (data?.range?.name ?? '') : conf.title;
    const intro = preset === 'range' ? data?.range?.holds : conf.intro;
    const filtered = Boolean(stone || metal || purity || budget);
    const select = 'border border-gold/30 bg-transparent px-3 py-2 text-[12px] text-charcoal';

    return (
        <main>
            <section className="relative bg-gradient-to-b from-[#6b2a34] via-[#2e1016] to-[#16070a] py-16 md:py-20 px-4 text-center text-white">
                <p className="eyebrow text-gold-light mb-3">{conf.eyebrow}</p>
                <h1 className="font-display text-4xl md:text-5xl">
                    {preset === 'search' && q ? <>Results for &ldquo;{q}&rdquo;</> : title}
                </h1>
                {intro && <p className="text-white/65 mt-4 max-w-xl mx-auto leading-relaxed">{intro}</p>}
                {preset === 'search' && (
                    <p className="text-white/55 text-xs uppercase tracking-[0.18em] mt-4">
                        Search by name, product code, range, metal, stone or purity
                    </p>
                )}
            </section>

            {preset !== 'range' && data?.ranges?.length > 0 && preset === 'all' && (
                <nav aria-label="Ranges" className="max-w-7xl mx-auto px-4 lg:px-8 pt-8 flex flex-wrap justify-center gap-2">
                    {data.ranges.filter((r) => r.count > 0).map((r) => (
                        <Link key={r.slug} to={r.slug === 'powermark' ? '/powermark' : `/ranges/${r.slug}`}
                            className="text-[11px] uppercase tracking-[0.18em] px-4 py-2 border border-gold/30 hover:border-gold text-charcoal/70">
                            {r.name}
                        </Link>
                    ))}
                </nav>
            )}

            <section className="max-w-7xl mx-auto px-4 lg:px-8 py-10">
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-gold/20 pb-5 mb-10">
                    <div className="flex flex-wrap items-center gap-2">
                        {preset !== 'coloured' && STONES.map(([value, label]) => (
                            <button key={value} onClick={() => setParam('stone', value)}
                                className={`text-[11px] uppercase tracking-[0.18em] px-4 py-2 border transition-colors ${stone === value ? 'border-gold bg-gold text-white' : 'border-gold/30 text-charcoal/70 hover:border-gold'}`}>
                                {label}
                            </button>
                        ))}
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <select aria-label="Metal" value={metal} onChange={(e) => setParam('metal', e.target.value)} className={select}>
                            {METALS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                        <select aria-label="Purity" value={purity} onChange={(e) => setParam('purity', e.target.value)} className={select}>
                            {PURITIES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                        <select aria-label="Budget" value={budget} onChange={(e) => setParam('budget', e.target.value)} className={select}>
                            {BUDGETS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                        <select aria-label="Sort" value={sort} onChange={(e) => setParam('sort', e.target.value)} className={select}>
                            {SORTS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                    </div>
                </div>

                {!loading && products && (
                    <p className="text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mb-6">
                        {total} piece{total === 1 ? '' : 's'}
                    </p>
                )}

                {loading ? (
                    <div className="grid grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
                        {Array.from({ length: 8 }).map((_, i) => <div key={i} className="aspect-[3/4] bg-ivory-dark animate-pulse" />)}
                    </div>
                ) : (
                    <>
                        <div className="grid grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
                            {(products?.data ?? []).map((p, i) => (
                                <Reveal key={p.id} delay={(i % 4) * 0.05} variant="zoom">
                                    <ProductCard product={p} />
                                </Reveal>
                            ))}
                        </div>

                        {products && products.data.length === 0 && (
                            <div className="text-center py-16">
                                <p className="font-display text-xl text-charcoal/60">
                                    {filtered || preset === 'search'
                                        ? 'No pieces match. Try fewer filters, or another word.'
                                        : (conf.empty ?? 'Pieces for this page are on their way.')}
                                </p>
                                <Link to="/custom-design" className="btn-outline mt-8 inline-block">Make a new design</Link>
                            </div>
                        )}
                        {preset === 'search' && !products && (
                            <p className="text-center py-16 font-display text-xl text-charcoal/60">
                                Type at least two letters to search, e.g. &ldquo;solitaire&rdquo;, &ldquo;22kt bangle&rdquo; or a product code.
                            </p>
                        )}

                        {products?.last_page > 1 && (
                            <div className="flex justify-center gap-2 mt-12">
                                {Array.from({ length: products.last_page }).map((_, i) => (
                                    <button key={i} onClick={() => { const n = new URLSearchParams(params); n.set('page', String(i + 1)); setParams(n); }}
                                        className={`w-10 h-10 border text-sm ${products.current_page === i + 1 ? 'border-gold bg-gold text-white' : 'border-gold/30'}`}>
                                        {i + 1}
                                    </button>
                                ))}
                            </div>
                        )}

                        {preset === 'search' && products && (
                            <p className="text-center text-sm text-charcoal/60 mt-12">
                                Can&rsquo;t find the design you have in mind?{' '}
                                <Link to="/custom-design" className="text-gold-ink underline underline-offset-2">Make a new design</Link>{' '}
                                and we will price it for you.
                            </p>
                        )}
                    </>
                )}
            </section>
        </main>
    );
}
