import { useRef } from 'react';
import { Link } from 'react-router-dom';
import Reveal from './Reveal';

function Stars({ n }) {
    return (
        <div className="flex justify-center gap-1 text-gold" aria-label={`${n} out of 5 stars`}>
            {[1, 2, 3, 4, 5].map((i) => (
                <svg key={i} width="14" height="14" viewBox="0 0 24 24" fill={i <= n ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="1.2" aria-hidden="true">
                    <path d="M12 2.6l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.5l-5.9 3.1 1.2-6.5L2.5 9.5l6.6-.9L12 2.6z" />
                </svg>
            ))}
        </div>
    );
}

const initials = (name = '') => name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase() || '★';

const dateLabel = (d) => (d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' }) : null);

/**
 * Customer reviews as a row of cards (Jewelbox "Real Stories" reference):
 * initials, name, date, stars, words. Fed only by approved reviews, and the
 * section is not shown at all until there is one. No autoplay: the row
 * scrolls by swipe or the arrow buttons.
 */
export default function TestimonialBand({ testimonials }) {
    const row = useRef(null);

    if (!testimonials?.length) return null;

    const scroll = (dir) => row.current?.scrollBy({ left: dir * row.current.clientWidth * 0.9, behavior: 'smooth' });

    return (
        <section className="py-20" aria-label="Customer reviews">
            <div className="max-w-7xl mx-auto px-4 lg:px-8">
                <Reveal className="text-center">
                    <p className="eyebrow text-gold-ink mb-3">Customer Words</p>
                    <h2 className="font-display text-3xl md:text-4xl gold-rule">Loved. Worn. Treasured.</h2>
                    <p className="text-charcoal/60 mt-4 max-w-xl mx-auto">
                        From proposals to heirlooms, in our customers&rsquo; own words.
                    </p>
                </Reveal>

                <div className="relative mt-12">
                    <ul ref={row} className="flex gap-5 overflow-x-auto snap-x snap-mandatory pb-2 pt-8 [scrollbar-width:none]">
                        {testimonials.map((r) => (
                            <li key={r.id} className="snap-start shrink-0 w-[85%] sm:w-[calc(50%-10px)] lg:w-[calc(33.333%-14px)]">
                                <article className="relative h-full bg-white/85 border border-gold/20 rounded-xl px-6 pt-12 pb-7 text-center shadow-[0_10px_30px_-18px_rgba(86,34,42,0.4)]">
                                    <span className="absolute -top-7 left-1/2 -translate-x-1/2 w-14 h-14 rounded-full bg-maroon text-white font-display text-lg flex items-center justify-center ring-4 ring-ivory" aria-hidden="true">
                                        {initials(r.name)}
                                    </span>
                                    <h3 className="text-sm font-medium text-charcoal">{r.name}</h3>
                                    {dateLabel(r.date) && <p className="text-[12px] text-charcoal/50 mt-0.5">{dateLabel(r.date)}</p>}
                                    <div className="mt-3"><Stars n={r.rating} /></div>
                                    <p className="text-[14px] text-charcoal/75 leading-relaxed mt-4">{r.body}</p>
                                    {r.product_name && (
                                        <Link to={`/product/${r.product_slug}`} className="inline-block text-[11px] uppercase tracking-[0.16em] text-gold-ink mt-4 hover:text-gold">
                                            {r.product_name}
                                        </Link>
                                    )}
                                </article>
                            </li>
                        ))}
                    </ul>

                    {testimonials.length > 3 && (
                        <div className="hidden lg:block">
                            {[[-1, 'Previous reviews', '-left-5', 'M15 6l-6 6 6 6'], [1, 'More reviews', '-right-5', 'M9 6l6 6-6 6']].map(([dir, label, pos, d]) => (
                                <button key={dir} type="button" onClick={() => scroll(dir)} aria-label={label}
                                    className={`absolute ${pos} top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white border border-gold/30 hover:border-gold flex items-center justify-center shadow`}>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" aria-hidden="true"><path d={d} /></svg>
                                </button>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}
