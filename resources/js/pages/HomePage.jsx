import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import api from '../api';
import Reveal from '../components/Reveal';
import { ShowcaseRing } from '../components/CategoryShowcase';
import ProductCard from '../components/ProductCard';
import TestimonialBand from '../components/TestimonialBand';
import Counter from '../components/Counter';
import FeaturedCarousel from '../components/FeaturedCarousel';
import ExchangePanel from '../components/ExchangePanel';

const GOLD_PROMISES = [
    ['BIS Hallmarked', 'Every piece certified by the Bureau of Indian Standards'],
    ['14kt, 18kt & 22kt', 'Select your purity — certified and guaranteed'],
    ['No Making Deduction', 'Exchange Clavira gold for a new piece with no making-charge deduction'],
    ['Up to 98% Sell-back', 'Sell Clavira gold back for up to 98% of its gold value'],
];

const DIAMOND_PROMISES = [
    ['VVS Clarity', 'Near-flawless diamonds, visually perfect to the naked eye'],
    ['E–F Colour', 'Exceptional whiteness — the highest tier of diamond colour'],
    ['IGI Certified', 'Every stone independently graded and certified'],
    ['70% Return', 'Diamond value return backed by our lifetime exchange promise'],
];

const STATS = [
    { value: 98, suffix: '%', label: 'Max. gold value on sell-back' },
    { value: 70, suffix: '%', label: 'Diamond value return' },
    { value: 0, suffix: '', label: 'Making deduction on exchange' },
    { value: 50, suffix: '+', label: 'Countries shipped, insured' },
];

const heroLine = {
    hidden: { y: '110%' },
    show: (i) => ({
        y: 0,
        transition: { delay: 0.45 + i * 0.18, duration: 1.15, ease: [0.22, 1, 0.36, 1] },
    }),
};

// Gifting tiles: Clavira's own photos; each opens that occasion's collection.
const MOMENTS = [
    { slug: 'wedding', label: 'Wedding', line: 'For the vows, and every day after.', img: '/images/catalog/p38_00.jpg' },
    { slug: 'anniversary', label: 'Anniversary', line: 'Another year, another reason to shine.', img: '/images/catalog/d2-ring-06.jpg' },
    { slug: 'birthday', label: 'Birthday', line: 'Kept long after the candles are out.', img: '/images/catalog/p09_05.jpg' },
    { slug: 'just-because', label: 'Just Because', line: 'No occasion needed.', img: '/images/catalog/d2-pendant-02.jpg' },
    { slug: 'say-thanks', label: 'Say Thanks', line: 'Gratitude you can wear.', img: '/images/catalog/d2-bracelet-16.jpg' },
];

export default function HomePage() {
    const [data, setData] = useState(null);
    const [offers, setOffers] = useState([]);

    useEffect(() => {
        api.get('/home').then(({ data }) => setData(data)).catch(() => {});
        // Offer banner (PNG "Wedding Special" reference): only offers staff
        // have published and that are within their dates.
        api.get('/offers').then(({ data }) => setOffers(data.offers ?? [])).catch(() => {});
        window.scrollTo(0, 0);
    }, []);

    return (
        <main>
            {/* ---------- HERO ---------- */}
            <section className="relative min-h-[92vh] md:min-h-screen flex items-center justify-center overflow-hidden bg-charcoal">
                <img
                    src="/images/catalog/p01_01.jpg"
                    alt="Clavira fine jewellery"
                    className="ken-burns absolute inset-0 w-full h-full object-cover object-top opacity-70"
                />
                {/* Layered cinematic vignette */}
                <div className="absolute inset-0 bg-gradient-to-t from-charcoal via-charcoal/25 to-charcoal/45" />
                <div className="absolute inset-0 bg-[radial-gradient(75%_60%_at_50%_42%,transparent_0%,rgba(0,0,0,0.34)_100%)]" />
                <div className="hero-frame" aria-hidden="true" />

                <div className="relative text-center text-white px-6 max-w-4xl mx-auto pt-24 pb-20">
                    <motion.p
                        className="eyebrow text-gold-light mb-7"
                        initial={{ opacity: 0, letterSpacing: '0.55em' }}
                        animate={{ opacity: 1, letterSpacing: '0.3em' }}
                        transition={{ delay: 0.25, duration: 1.4, ease: 'easeOut' }}
                    >
                        Crafted for the Discerning Few
                    </motion.p>
                    <h1 className="font-display text-4xl md:text-6xl lg:text-7xl leading-[1.06] font-medium">
                        <span className="block overflow-hidden pb-1">
                            <motion.span className="block" variants={heroLine} initial="hidden" animate="show" custom={0}>
                                Gold that grows in value,
                            </motion.span>
                        </span>
                        <span className="block overflow-hidden pb-2">
                            <motion.span className="block" variants={heroLine} initial="hidden" animate="show" custom={1}>
                                <span className="italic text-gold-light">diamonds</span> that never stop shining.
                            </motion.span>
                        </span>
                    </h1>
                    <motion.div
                        className="mt-11 flex flex-col sm:flex-row gap-4 justify-center"
                        initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 1.15, duration: 1 }}
                    >
                        <Link to="/collections" className="btn-gold">Explore the Edits</Link>
                        <Link to="/category/rings" className="btn-dark-outline">Shop Jewellery</Link>
                    </motion.div>
                    <motion.p
                        className="mt-12 text-[11px] uppercase tracking-[0.28em] text-white/60"
                        initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: 1.5, duration: 1 }}
                    >
                        BIS Hallmarked <span className="text-gold/70 mx-1.5">✦</span> IGI Certified <span className="text-gold/70 mx-1.5">✦</span> Est. in Excellence
                    </motion.p>
                </div>

                <motion.div
                    className="absolute bottom-7 left-1/2 -translate-x-1/2 flex flex-col items-center gap-2"
                    initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: 1.9, duration: 1 }}
                    aria-hidden="true"
                >
                    <span className="text-[9px] uppercase tracking-[0.3em] text-white/50">Discover</span>
                    <span className="scroll-cue" />
                </motion.div>
            </section>

            {/* Trust signals live in the site-wide <TrustBar /> (mounted in App.jsx
                above the footer) — the homepage no longer repeats them here. */}

            {/* ---------- CURRENT OFFER ---------- */}
            {offers.length > 0 && (
                <section className="bg-[radial-gradient(120%_140%_at_80%_0%,#56222a_0%,#2a0c11_60%,#16070a_100%)] text-white">
                    <Link to="/offers" className="max-w-7xl mx-auto px-4 lg:px-8 py-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-center group">
                        <span className="eyebrow text-gold-light !text-[10px]">{offers[0].bank ? `${offers[0].bank} Offer` : 'Offer'}</span>
                        <span className="font-display text-xl md:text-2xl">{offers[0].title}</span>
                        <span className="text-[11px] uppercase tracking-[0.18em] text-gold-light group-hover:text-white transition-colors">
                            {offers.length > 1 ? `See all ${offers.length} offers` : 'Details & terms'} →
                        </span>
                    </Link>
                </section>
            )}

            {/* ---------- CATEGORIES ---------- */}
            <section className="max-w-7xl mx-auto px-4 lg:px-8 py-24">
                <Reveal className="text-center mb-14">
                    <p className="eyebrow text-gold-ink mb-3">Collections</p>
                    <h2 className="font-display text-3xl md:text-5xl gold-rule">A Curated World of Brilliance</h2>
                </Reveal>
                <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
                    {(data?.categories ?? []).map((cat, i) => (
                        <Reveal key={cat.id} delay={i * 0.06} variant="zoom">
                            <Link to={`/category/${cat.slug}`} className="group block relative img-zoom card-lift aspect-[4/5] bg-ivory-dark">
                                {cat.hero_image && (
                                    <img src={`/${cat.hero_image}`} alt={cat.name} loading="lazy" className="w-full h-full object-cover" />
                                )}
                                <div className="absolute inset-0 bg-gradient-to-t from-charcoal/80 via-transparent to-transparent" />
                                <div className="absolute inset-0 border border-gold/0 group-hover:border-gold/40 transition-colors duration-700 pointer-events-none" />
                                <div className="absolute bottom-0 inset-x-0 p-5 text-white">
                                    <h3 className="font-display text-xl md:text-2xl">{cat.name}</h3>
                                    <p className="text-[10px] md:text-[11px] uppercase tracking-[0.18em] text-white/70 mt-1">{cat.tagline}</p>
                                    <span className="block h-px w-0 group-hover:w-12 bg-gold-light transition-all duration-700 mt-3" />
                                </div>
                            </Link>
                        </Reveal>
                    ))}
                    {/* Craftsmanship tile completes the grid */}
                    <Reveal delay={0.42} variant="zoom">
                        <Link to="/craftsmanship" className="group block relative img-zoom card-lift aspect-[4/5] bg-charcoal">
                            <img src="/images/catalog/p49_00.jpg" alt="Clavira craftsmanship" loading="lazy" className="w-full h-full object-cover opacity-80" />
                            <div className="absolute inset-0 bg-gradient-to-t from-charcoal/90 via-transparent to-transparent" />
                            <div className="absolute inset-0 border border-gold/0 group-hover:border-gold/40 transition-colors duration-700 pointer-events-none" />
                            <div className="absolute bottom-0 inset-x-0 p-5 text-white">
                                <h3 className="font-display text-xl md:text-2xl">Craftsmanship</h3>
                                <p className="text-[10px] md:text-[11px] uppercase tracking-[0.18em] text-gold-light mt-1">From furnace to forever</p>
                                <span className="block h-px w-0 group-hover:w-12 bg-gold-light transition-all duration-700 mt-3" />
                            </div>
                        </Link>
                    </Reveal>
                </div>
            </section>

            {/* ---------- THE DESIGN LIBRARY (CAD designs, made to order) ---------- */}
            {data?.library?.images?.length > 2 && (
                <section className="bg-gradient-to-b from-[#6b2a34] via-[#2e1016] to-[#16070a] text-white pt-16 md:pt-20 pb-12 md:pb-16 overflow-hidden" data-testid="home-design-library">
                    <Reveal className="text-center px-4">
                        <p className="eyebrow text-gold-light mb-3">Made to order</p>
                        <h2 className="font-display text-3xl md:text-5xl">The Design Library</h2>
                        <p className="text-white/60 text-sm mt-3 max-w-xl mx-auto">
                            Hundreds of designs, each made for you in BIS-hallmarked gold. Turn them in 3D on every category page.
                        </p>
                    </Reveal>
                    <div className="relative mt-8 md:mt-10">
                        <ShowcaseRing images={data.library.images} />
                    </div>
                    <div className="flex flex-wrap justify-center gap-2 md:gap-3 mt-8 px-4">
                        {data.library.categories.map((c) => (
                            <Link
                                key={c.slug}
                                to={`/category/${c.slug}?library=1`}
                                className="border border-gold/50 text-gold-light text-[11px] uppercase tracking-[0.18em] px-4 py-2 hover:bg-gold hover:text-white transition-colors"
                            >
                                {c.name}
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {/* ---------- OLD GOLD EXCHANGE (Tanishq-style: photo panel + calculator) ---------- */}
            <section id="gold-exchange" className="max-w-6xl mx-auto px-4 lg:px-8 pb-24">
                <Reveal className="text-center mb-8">
                    <p className="eyebrow text-gold-ink mb-3">Exchange Value</p>
                    <h2 className="font-display text-3xl md:text-4xl">Calculate Your Old Gold Value</h2>
                    <p className="mt-3 text-charcoal/60 italic font-display text-lg">Find out what your old gold is worth, at today&rsquo;s rate.</p>
                    <Link to="/gold-exchange" className="inline-block mt-3 text-[11px] uppercase tracking-[0.18em] text-gold-ink hover:underline">How exchange works →</Link>
                </Reveal>
                <Reveal><ExchangePanel rate={data?.gold_rate} /></Reveal>
            </section>

            {/* ---------- THE RANGES ---------- */}
            {data?.ranges?.length > 0 && (
                <section className="max-w-7xl mx-auto px-4 lg:px-8 pb-20">
                    <Reveal className="text-center mb-10">
                        <p className="eyebrow text-gold-ink mb-3">Our Exclusive Brands</p>
                        <h2 className="font-display text-3xl md:text-5xl gold-rule">One House, Many Stories</h2>
                    </Reveal>
                    <div className={`grid grid-cols-2 md:grid-cols-3 gap-4 ${data.ranges.length % 3 ? 'lg:grid-cols-4' : ''}`}>
                        {data.ranges.map((r, i) => (
                            <Reveal key={r.slug} delay={i * 0.05} variant="zoom">
                                <Link to={r.slug === 'powermark' ? '/powermark' : `/ranges/${r.slug}`}
                                    className="group block h-full border border-gold/30 bg-white/60 hover:border-gold p-6 text-center transition-colors">
                                    <p className="font-display text-2xl text-gold-ink">{r.name}</p>
                                    <p className="text-xs text-charcoal/60 mt-2 leading-relaxed">{r.holds}</p>
                                    <span className="inline-block text-[10px] uppercase tracking-[0.18em] text-gold-ink mt-4 group-hover:underline">
                                        {r.count > 0 || r.slug === 'powermark' ? 'Explore →' : 'Pieces coming soon'}
                                    </span>
                                </Link>
                            </Reveal>
                        ))}
                    </div>
                </section>
            )}

            {/* ---------- FEATURED (fanned carousel) ---------- */}
            <FeaturedCarousel products={(data?.featured ?? []).slice(0, 8)} />

            {/* ---------- NEW ARRIVALS ---------- */}
            {data?.new_arrivals?.length > 0 && (
                <section className="max-w-7xl mx-auto px-4 lg:px-8 py-20">
                    <div className="flex items-end justify-between gap-4 mb-10">
                        <Reveal>
                            <p className="eyebrow text-gold-ink mb-3">Just In</p>
                            <h2 className="font-display text-3xl md:text-5xl">New Arrivals</h2>
                        </Reveal>
                        <Link to="/new-arrivals" className="text-[11px] uppercase tracking-[0.18em] text-gold-ink hover:underline shrink-0">View all →</Link>
                    </div>
                    <div className="flex gap-5 overflow-x-auto pb-4 snap-x">
                        {data.new_arrivals.map((p) => (
                            <div key={p.id} className="shrink-0 w-[46%] sm:w-[31%] lg:w-[23%] snap-start">
                                <ProductCard product={p} />
                            </div>
                        ))}
                    </div>
                </section>
            )}

            {/* ---------- GIFTS FOR EVERY MOMENT (PCJ-style story tiles) ---------- */}
            <section className="max-w-7xl mx-auto px-4 lg:px-8 pb-20">
                <Reveal className="text-center mb-10">
                    <p className="eyebrow text-gold-ink mb-3">Gifting</p>
                    <h2 className="font-display text-3xl md:text-5xl gold-rule">For Every Moment</h2>
                </Reveal>
                <div className="flex lg:grid lg:grid-cols-5 gap-3 md:gap-4 overflow-x-auto snap-x pb-2 -mx-4 px-4 lg:mx-0 lg:px-0">
                    {MOMENTS.map((m) => (
                        <Link key={m.slug} to={`/collections/${m.slug}`}
                            className="group relative shrink-0 w-[62%] sm:w-[38%] lg:w-auto snap-start aspect-[3/4] overflow-hidden rounded-sm bg-charcoal">
                            <img src={m.img} alt="" loading="lazy" className="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" />
                            <div className="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-transparent" />
                            <div className="absolute inset-x-0 bottom-0 p-5 text-white">
                                <p className="eyebrow text-gold-light !text-[10px] mb-1.5">{m.label}</p>
                                <p className="font-display text-xl leading-snug">{m.line}</p>
                            </div>
                        </Link>
                    ))}
                </div>
                <nav aria-label="About Clavira" className="mt-8 grid grid-cols-3 border-y border-gold/25 bg-ivory/70">
                    {[['/about', 'About Clavira'], ['/craftsmanship', 'Craftsmanship'], ['/custom-design', 'Make a New Design']].map(([to, l], i) => (
                        <Link key={to} to={to} className={`py-4 text-center text-[11px] sm:text-xs uppercase tracking-[0.18em] text-charcoal/80 hover:text-gold-ink ${i ? 'border-l border-gold/25' : ''}`}>{l}</Link>
                    ))}
                </nav>
            </section>

            {/* ---------- VIDEO (only once a film is supplied) ---------- */}
            {data?.home_video && (
                <section className="bg-[#16070a]">
                    <video
                        src={`/${data.home_video.src}`}
                        poster={data.home_video.poster ? `/${data.home_video.poster}` : undefined}
                        autoPlay muted loop playsInline preload="metadata"
                        className="w-full max-h-[80vh] object-cover"
                        aria-label="Clavira in motion"
                    />
                </section>
            )}

            {/* ---------- JADAU HERITAGE BAND ---------- */}
            <section className="bg-charcoal text-white overflow-hidden">
                <div className="max-w-7xl mx-auto grid lg:grid-cols-2">
                    <Reveal variant="left" className="img-zoom">
                        <img src="/images/catalog/p42_01.jpg" alt="Jadau Kundan craftsmanship" loading="lazy" className="w-full h-full object-cover min-h-[320px]" />
                    </Reveal>
                    <div className="flex flex-col justify-center p-10 lg:p-20">
                        <Reveal variant="right">
                            <p className="eyebrow text-gold-light mb-4">Jadau Kundan</p>
                            <h2 className="font-display text-3xl md:text-5xl leading-tight">Jadau — Reimagined</h2>
                            <p className="mt-6 text-white/70 leading-relaxed max-w-lg">
                                Rooted in Rajputana heritage, Jadau is the art of setting uncut stones into gold
                                with exquisite precision. Finished with the luminous grace of Kundan work, each
                                piece carries a timeless sense of regal elegance.
                            </p>
                            <Link to="/collections/heritage-kundan-edit" className="btn-dark-outline mt-8 self-start">
                                The Heritage Kundan Edit
                            </Link>
                        </Reveal>
                    </div>
                </div>
            </section>

            {/* ---------- THE CRAFTSMEN ---------- */}
            <section className="max-w-7xl mx-auto px-4 lg:px-8 pt-24">
                <Reveal className="text-center mb-12">
                    <p className="eyebrow text-gold-ink mb-3">The Atelier</p>
                    <h2 className="font-display text-3xl md:text-5xl gold-rule">The Hands Behind Every Piece</h2>
                    <p className="text-charcoal/65 mt-5 max-w-2xl mx-auto leading-relaxed">
                        Each Clavira piece passes through the hands of designers, setters and polishers before it is
                        hallmarked and certified.
                    </p>
                </Reveal>
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    {[
                        ['p51_00', 'Design', 'Every piece starts as a precise 3D model.'],
                        ['p50_00', 'Setting', 'Stones set and secured by hand, then checked.'],
                        ['p52_03', 'Finishing', 'Polished and plated to a lasting mirror finish.'],
                        ['p52_09', 'Inspection', 'Checked under 40x magnification before certification.'],
                    ].map(([img, title, text], i) => (
                        <Reveal key={img} delay={i * 0.06} variant="zoom" className="group">
                            <div className="img-zoom aspect-[4/5] bg-ivory-dark overflow-hidden">
                                <img src={`/images/catalog/${img}.jpg`} alt="" loading="lazy" className="w-full h-full object-cover" />
                            </div>
                            <p className="font-display text-xl mt-4">{title}</p>
                            <p className="text-xs text-charcoal/60 mt-1 leading-relaxed">{text}</p>
                        </Reveal>
                    ))}
                </div>
                <div className="text-center mt-10">
                    <Link to="/craftsmanship" className="btn-outline">Inside the Atelier</Link>
                </div>
            </section>

            {/* ---------- PROMISE COUNTERS ---------- */}
            <section id="promise" className="max-w-7xl mx-auto px-4 lg:px-8 py-24">
                <Reveal className="text-center mb-14">
                    <p className="eyebrow text-gold-ink mb-3">Our Promise</p>
                    <h2 className="font-display text-3xl md:text-5xl gold-rule">Pure Gold. Guilt-Free Brilliance.</h2>
                </Reveal>

                <div className="grid grid-cols-2 md:grid-cols-4 gap-px bg-gold/20 border border-gold/20 mb-16">
                    {STATS.map(({ value, suffix, label }, i) => (
                        <Reveal key={label} delay={i * 0.08} className="bg-ivory text-center py-10 px-4">
                            <p className="font-display text-4xl md:text-5xl text-gold">
                                <Counter value={value} suffix={suffix} />
                            </p>
                            <p className="text-[10px] md:text-[11px] uppercase tracking-[0.2em] text-charcoal/60 mt-3">{label}</p>
                        </Reveal>
                    ))}
                </div>

                <div className="grid md:grid-cols-2 gap-10 lg:gap-16">
                    <div>
                        <h3 className="font-display text-2xl text-center mb-8">The Gold Promise</h3>
                        <div className="grid grid-cols-2 gap-5">
                            {GOLD_PROMISES.map(([title, desc], i) => (
                                <Reveal key={title} delay={i * 0.05} variant="zoom" className="border border-gold/30 p-6 text-center">
                                    <p className="font-display text-xl text-gold">{title}</p>
                                    <p className="text-xs text-charcoal/60 mt-2 leading-relaxed">{desc}</p>
                                </Reveal>
                            ))}
                        </div>
                    </div>
                    <div>
                        <h3 className="font-display text-2xl text-center mb-8">The Diamond Promise</h3>
                        <div className="grid grid-cols-2 gap-5">
                            {DIAMOND_PROMISES.map(([title, desc], i) => (
                                <Reveal key={title} delay={i * 0.05} variant="zoom" className="border border-gold/30 p-6 text-center bg-charcoal text-white">
                                    <p className="font-display text-xl text-gold-light">{title}</p>
                                    <p className="text-xs text-white/60 mt-2 leading-relaxed">{desc}</p>
                                </Reveal>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            {/* ---------- THE EDITS ---------- */}
            <section className="bg-ivory-dark/60 py-24">
                <div className="max-w-7xl mx-auto px-4 lg:px-8">
                    <Reveal className="text-center mb-14">
                        <p className="eyebrow text-gold-ink mb-3">Special Collections</p>
                        <h2 className="font-display text-3xl md:text-5xl gold-rule">The Clavira Edits</h2>
                    </Reveal>
                    <div className="flex gap-5 overflow-x-auto pb-4 snap-x">
                        {(data?.collections ?? []).map((col) => (
                            <Link
                                key={col.id}
                                to={`/collections/${col.slug}`}
                                className="group shrink-0 w-64 md:w-72 snap-start"
                            >
                                <div className="img-zoom card-lift aspect-[3/4] bg-ivory-dark relative">
                                    {col.hero_image && (
                                        <img src={`/${col.hero_image}`} alt={col.name} loading="lazy" className="w-full h-full object-cover" />
                                    )}
                                    <div className="absolute inset-0 bg-gradient-to-t from-charcoal/70 to-transparent" />
                                    <div className="absolute inset-0 border border-gold/0 group-hover:border-gold/40 transition-colors duration-700 pointer-events-none" />
                                    <div className="absolute bottom-0 p-5 text-white">
                                        <p className="text-[10px] uppercase tracking-[0.2em] text-gold-light">{col.badge}</p>
                                        <h3 className="font-display text-xl leading-snug mt-1">{col.name}</h3>
                                    </div>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            {/* ---------- CUSTOMER WORDS ---------- */}
            <TestimonialBand testimonials={data?.testimonials} />

            {/* ---------- NRI BAND ---------- */}
            <section className="max-w-7xl mx-auto px-4 lg:px-8 py-24">
                <div className="grid lg:grid-cols-2 bg-charcoal text-white overflow-hidden">
                    <div className="flex flex-col justify-center p-10 lg:p-16 order-2 lg:order-1">
                        <Reveal variant="left">
                            <p className="eyebrow text-gold-light mb-4">NRI Collection</p>
                            <h2 className="font-display text-3xl md:text-4xl leading-tight">Carrying India, Wherever You Are</h2>
                            <ul className="mt-6 space-y-3 text-white/70 text-sm leading-relaxed">
                                <li>✦ Designed for the global Indian — boardroom to ballroom</li>
                                <li>✦ Fully insured international shipping to 50+ countries</li>
                                <li>✦ Every piece arrives with BIS hallmark and IGI certificate</li>
                            </ul>
                            <Link to="/nri" className="btn-dark-outline mt-8 self-start">Explore NRI Fusion</Link>
                        </Reveal>
                    </div>
                    <Reveal variant="right" className="img-zoom order-1 lg:order-2">
                        <img src="/images/catalog/d2-necklace-12.jpg" alt="NRI collection" loading="lazy" className="w-full h-full object-cover min-h-[300px]" />
                    </Reveal>
                </div>
            </section>
        </main>
    );
}
