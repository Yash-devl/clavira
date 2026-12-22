import { Link } from 'react-router-dom';

// Storefront trust strip: the assurances Indian jewellers keep on-screen
// (PCJ / Angara pattern from the "Website details" references, round icon
// badges). Rendered site-wide above the footer. Each line restates a policy
// that already exists; nothing new is promised here.
const ITEMS = [
    ['M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z M9 12l2 2 4-4', 'BIS Hallmarked', 'Certified pure gold', '/faq'],
    ['M6 4h12l3 5-9 11L3 9l3-5z M3 9h18 M9 4l3 16 3-16', 'IGI Certified', 'Every diamond graded', '/verify'],
    ['M3 7h11v9H3z M14 10h4l3 3v3h-7z M7 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z M17 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z', 'Insured Shipping', 'Worldwide, fully covered', '/policies/shipping'],
    ['M4 12a8 8 0 0113.7-5.6L20 9 M20 4v5h-5 M20 12a8 8 0 01-13.7 5.6L4 15 M4 20v-5h5', '15-Day Returns', 'Easy & hassle-free', '/policies/returns'],
    ['M12 2v4 M12 18v4 M4.9 4.9l2.8 2.8 M16.3 16.3l2.8 2.8 M2 12h4 M18 12h4 M4.9 19.1l2.8-2.8 M16.3 7.7l2.8-2.8', 'Lifetime Exchange', 'Up to 98% on sell-back', '/policies/exchange'],
];

export default function TrustBar() {
    return (
        <section className="border-y border-gold/15 bg-[linear-gradient(90deg,rgba(86,34,42,0.06),rgba(255,255,255,0.35),rgba(86,34,42,0.06))]" aria-label="Our assurances">
            <ul className="max-w-7xl mx-auto px-4 lg:px-8 py-8 md:py-10 flex flex-wrap justify-center gap-y-8">
                {ITEMS.map(([d, title, sub, to]) => (
                    <li key={title} className="w-1/3 md:w-1/5 px-1">
                        <Link to={to} className="group flex flex-col items-center text-center">
                            <span className="w-14 h-14 md:w-[72px] md:h-[72px] rounded-full bg-white shadow-[0_6px_20px_-8px_rgba(86,34,42,0.35)] ring-1 ring-gold/25 flex items-center justify-center text-maroon group-hover:ring-gold transition">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.2" aria-hidden="true">
                                    <path d={d} strokeLinecap="round" strokeLinejoin="round" />
                                </svg>
                            </span>
                            <span className="mt-3 text-[10px] md:text-[11px] uppercase tracking-[0.14em] text-charcoal font-medium leading-tight">{title}</span>
                            <span className="hidden md:block text-[11px] text-charcoal/60 mt-1">{sub}</span>
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
