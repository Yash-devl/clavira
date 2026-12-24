import { useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api';
import Logo from './Logo';
import { useConsent } from '../consent';

/**
 * A consent choice must be as easy to change as it was to give, so the banner
 * stays reachable from every page. Hidden entirely when no tags are configured.
 */
function CookieSettingsLink() {
    const { needed, reopen } = useConsent();

    if (!needed) return null;

    return (
        <>
            {' · '}
            <button type="button" onClick={reopen} className="underline hover:text-white/70">
                Cookie settings
            </button>
        </>
    );
}

function Newsletter() {
    const [email, setEmail] = useState('');
    const [msg, setMsg] = useState('');
    const [busy, setBusy] = useState(false);

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        try {
            const { data } = await api.post('/newsletter', { email, source: 'footer' });
            setMsg(data.message);
            setEmail('');
        } catch {
            setMsg('Please enter a valid email.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <div>
            <h3 className="eyebrow text-gold-ink mb-4">The Clavira Circle</h3>
            <p className="text-sm text-white/60 mb-4 leading-relaxed">New collections, private previews and the stories behind our craft.</p>
            {msg ? (
                <p className="text-sm text-gold-light">{msg}</p>
            ) : (
                <form onSubmit={submit} className="flex">
                    <input
                        type="email" required value={email} onChange={(e) => setEmail(e.target.value)}
                        aria-label="Your email address"
                        placeholder="Your email"
                        className="flex-1 min-w-0 bg-transparent border border-white/25 focus:border-gold px-3 py-2.5 text-sm text-white placeholder:text-white/55"
                    />
                    <button type="submit" disabled={busy} className="bg-gold text-white px-4 text-xs uppercase tracking-[0.15em] hover:bg-gold-light transition-colors">
                        Join
                    </button>
                </form>
            )}
        </div>
    );
}

// Grouped the way Indian jewellers' footers are (website plan "Website details"
// references: Tanishq, CaratLane, PCJ): shop, know your jewellery, customer
// care, about, policies.
const LINKS = {
    Shop: [
        ['All Jewellery', '/shop'],
        ['New Arrivals', '/new-arrivals'],
        ['Rings', '/category/rings'],
        ['Necklaces', '/category/necklaces'],
        ['Earrings', '/category/earrings'],
        ['Bangles', '/category/bangles'],
        ['Bridal', '/bridal'],
        ["Men's", '/men'],
        ['Coloured Diamonds', '/coloured-diamonds'],
        ['The Edits', '/collections'],
        ['NRI Collection', '/nri'],
    ],
    'Know Your Jewellery': [
        ['Jewellery Guide', '/guides'],
        ['Search with a Photo', '/similar'],
        ['Diamond Guide', '/guides#diamonds'],
        ['Gold Purity Guide', '/guides#gold'],
        ['Jewellery Care', '/guides#care'],
        ['Care, News & Events', '/journal'],
        ["Today's Gold Rate", '/gold-rate'],
        ['Gold Rate Alert', '/gold-rate-alert'],
        ['Verify Certificate', '/verify'],
    ],
    'Customer Care': [
        ['Track Your Order', '/account/orders'],
        ['Make a New Design', '/custom-design'],
        ['Jewellery Makeover', '/services/makeover'],
        ['Book a Consultation', '/consultation'],
        ['Offers', '/offers'],
        ['Repair & Restoration', '/services/repair'],
        ['Help & FAQs', '/faq'],
        ['Contact Us', '/contact'],
    ],
    About: [
        ['About Clavira', '/about'],
        ['Craftsmanship', '/craftsmanship'],
        ['Powermark', '/powermark'],
        ['Shop by Occasion', '/occasions'],
    ],
    Policies: [
        ['Shipping', '/policies/shipping'],
        ['Returns & Exchange', '/policies/returns'],
        ['Old Gold Exchange Calculator', '/gold-exchange'],
        ['Exchange & Buy-back', '/policies/exchange'],
        ['Privacy', '/policies/privacy'],
        ['Terms', '/policies/terms'],
        ['Cookie Policy', '/policies/cookies'],
    ],
};

// "Popular jewellery collections" link block (Joyalukkas / Indriya pattern):
// plain links into filtered listings, useful to shoppers and to search engines.
const CATS = [['Rings', 'rings'], ['Earrings', 'earrings'], ['Necklaces', 'necklaces'], ['Bangles', 'bangles'], ['Bracelets', 'bracelets'], ['Pendants', 'pendants'], ['Mangalsutra', 'mangalsutra']];
const POPULAR = [
    ['Lab-Grown Diamond Jewellery', CATS.map(([l, c]) => [`Lab-Grown Diamond ${l}`, `/shop?stone=lab_grown&category=${c}`])],
    ['Natural Diamond Jewellery', CATS.slice(0, 6).map(([l, c]) => [`Natural Diamond ${l}`, `/shop?stone=natural&category=${c}`])],
    ['Gold Jewellery', [
        ['22kt Gold Jewellery', '/shop?purity=22'], ['18kt Gold Jewellery', '/shop?purity=18'], ['14kt Gold Jewellery', '/shop?purity=14'],
        ['Yellow Gold', '/shop?metal=yellow'], ['White Gold', '/shop?metal=white'], ['Rose Gold', '/shop?metal=rose'],
        ['Plain Gold Jewellery', '/shop?stone=none'],
    ]],
    ['Heritage & Bridal', [
        ['Polki Jewellery', '/shop?stone=polki'], ['Jadau Kundan', '/collections/heritage-kundan-edit'],
        ['Bridal Jewellery', '/bridal'], ['Maang Tikka', '/category/maang-tikka'], ['Nose Pins', '/category/nose-pins'],
    ]],
    ['By Budget', [
        ['Under ₹50,000', '/shop?budget=0-50000'], ['₹50,000 – ₹1 lakh', '/shop?budget=50000-100000'],
        ['₹1 – 2 lakh', '/shop?budget=100000-200000'], ['₹2 – 5 lakh', '/shop?budget=200000-500000'], ['Above ₹5 lakh', '/shop?budget=500000-'],
    ]],
];

// Contact row. A number still at its placeholder (+91 90000 00000) is not shown:
// a customer must never be given a number that doesn't ring.
const ICONS = {
    Call: 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z',
    WhatsApp: 'M3 21l1.7-5A8.5 8.5 0 1112 20.5a8.6 8.6 0 01-4-1L3 21z M9 9c0 3 3 6 6 6l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2L9 9z',
    Email: 'M3 6h18v12H3z M3 7l9 6 9-6',
    Chat: 'M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z',
};
const CONTACT = (() => {
    const c = window.__CLAVIRA ?? {};
    const real = (v) => v && !/0{9}$/.test(String(v).replace(/\D/g, ''));
    return [
        real(c.phone) && ['Call', c.phone, `tel:${String(c.phone).replace(/\s/g, '')}`],
        ['Chat', 'Ask us anything', '#help'],
        real(c.whatsapp) && ['WhatsApp', `+${c.whatsapp}`, `https://wa.me/${c.whatsapp}`],
        c.email && ['Email', c.email, `mailto:${c.email}`],
    ].filter(Boolean);
})();

const PAYMENTS = ['UPI', 'Visa', 'Mastercard', 'RuPay', 'Net Banking', 'Wallets'];

export default function Footer() {
    return (
        <>
        <div aria-hidden="true" className="foil-border mt-24" />
        {/* Deep maroon, the product backdrop's colour (Tanishq-style footer). */}
        <footer className="bg-[radial-gradient(120%_90%_at_50%_0%,#4a1820_0%,#2a0c11_55%,#16070a_100%)] text-white/80">
            <div className="max-w-7xl mx-auto px-4 lg:px-8 py-16">
                <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-7 gap-x-8 gap-y-12">
                    <div className="col-span-2">
                        <Logo light />
                        <p className="mt-6 max-w-md text-sm leading-relaxed text-white/60">
                            Heritage shaped by master craftsmanship, and brilliance refined into a curated
                            collection of exceptional jewellery. Crafted for the discerning few.
                        </p>
                        <div className="flex flex-wrap gap-x-6 gap-y-2 mt-6 text-[11px] uppercase tracking-[0.2em] text-gold-light">
                            <span>BIS Hallmarked</span>
                            <span>IGI Certified</span>
                        </div>
                        <div className="mt-8 max-w-sm">
                            <Newsletter />
                        </div>
                    </div>

                    {Object.entries(LINKS).map(([title, links]) => (
                        <nav key={title} aria-label={title}>
                            <h3 className="eyebrow text-gold-light mb-5">{title}</h3>
                            <ul className="space-y-3">
                                {links.map(([label, to]) => (
                                    <li key={to}>
                                        <Link to={to} className="text-sm text-white/70 hover:text-gold-light transition-colors">
                                            {label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    ))}
                </div>

                {CONTACT.length > 0 && (
                    <div className="border-t border-white/10 mt-14 pt-8 flex flex-wrap gap-x-12 gap-y-5">
                        {CONTACT.map(([label, value, href]) => (
                            <a key={label} href={href} className="group flex items-center gap-3"
                                {...(href.startsWith('http') ? { target: '_blank', rel: 'noreferrer' } : {})}
                                {...(href === '#help' ? { onClick: (e) => { e.preventDefault(); window.dispatchEvent(new Event('clavira:help')); } } : {})}>
                                <span className="w-10 h-10 rounded-full border border-white/20 group-hover:border-gold-light flex items-center justify-center text-gold-light">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.3" aria-hidden="true">
                                        <path d={ICONS[label]} strokeLinecap="round" strokeLinejoin="round" />
                                    </svg>
                                </span>
                                <span>
                                    <span className="block text-[10px] uppercase tracking-[0.2em] text-gold-light">{label}</span>
                                    <span className="text-sm text-white/75 group-hover:text-gold-light">{value}</span>
                                </span>
                            </a>
                        ))}
                    </div>
                )}

                {/* Brand text (Joyalukkas / Indriya references), in Clavira's own words. */}
                <section aria-label="Why Clavira" className="border-t border-white/10 mt-14 pt-8 grid md:grid-cols-2 gap-x-12 gap-y-4 text-[13px] leading-relaxed text-white/55">
                    <div>
                        <h3 className="text-white/85 font-medium mb-2">Clavira: fine jewellery, online and made in India</h3>
                        <p>Lab-grown and natural diamond jewellery and Jadau Kundan heritage pieces, set in BIS-hallmarked gold and priced openly at the day&rsquo;s gold rate, with every charge shown.</p>
                    </div>
                    <ul className="space-y-1.5">
                        <li><span className="text-white/85">Hallmarked and certified:</span> BIS-hallmarked gold, IGI-certified lab-grown diamonds.</li>
                        <li><span className="text-white/85">Exchange and sell back:</span> no making-charge deduction on exchange, up to 98% of gold value on sell-back.</li>
                        <li><span className="text-white/85">15-day returns</span> on ready-to-ship pieces, unworn.</li>
                        <li><span className="text-white/85">Insured delivery</span> across India and to 50+ countries.</li>
                    </ul>
                </section>

                <details className="group border-t border-white/10 mt-8 pt-8">
                    <summary className="cursor-pointer list-none flex items-center justify-between eyebrow text-gold-light">
                        Popular Jewellery Collections
                        <span className="text-white/50 transition-transform group-open:rotate-45 text-lg leading-none">+</span>
                    </summary>
                    <div className="mt-6 space-y-4">
                        {POPULAR.map(([title, links]) => (
                            <p key={title} className="text-[13px] leading-relaxed text-white/55">
                                <span className="text-white/85 font-medium">{title}</span>
                                {' — '}
                                {links.map(([label, to], i) => (
                                    <span key={to}>
                                        {i > 0 && <span className="text-white/25"> | </span>}
                                        <Link to={to} className="hover:text-gold-light transition-colors">{label}</Link>
                                    </span>
                                ))}
                            </p>
                        ))}
                    </div>
                </details>

                <div className="border-t border-white/10 mt-8 pt-8 flex flex-wrap items-center gap-3">
                    <span className="text-[10px] uppercase tracking-[0.2em] text-white/55 mr-2">Secure payments via Razorpay</span>
                    {PAYMENTS.map((m) => (
                        <span key={m} className="text-[11px] text-white/75 border border-white/20 rounded px-2.5 py-1">{m}</span>
                    ))}
                </div>

                <div className="border-t border-white/10 mt-8 pt-8 grid gap-4 md:flex md:items-center md:justify-between">
                    <p className="text-xs text-white/55">
                        © {new Date().getFullYear()} Clavira. All rights reserved.
                        <CookieSettingsLink />
                    </p>
                    <p className="text-xs text-white/55 max-w-xl">
                        Designs shown are curated references; final creations may vary with customization.
                    </p>
                </div>
            </div>
        </footer>
        </>
    );
}
