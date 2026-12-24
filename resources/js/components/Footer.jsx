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

// Columns follow the Tanishq, PNG and CaratLane footers Vikash sent (24 Dec
// 2026). A third entry 'soon' marks a service that is announced but not live.
const STORE = window.__CLAVIRA?.store_address;
const LINKS = {
    'Customer Service': [
        ['Delivery Information', '/policies/shipping'],
        ['International Shipping', '/policies/international-shipping'],
        ['Payment Options', '/policies/payment-options'],
        ['Track Your Order', '/account/orders'],
        ['Returns & Exchange', '/policies/returns'],
        ['Cancellation Policy', '/policies/cancellation'],
        ['Buy Back Policy', '/policies/exchange'],
        STORE ? ['Find a Store', `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(STORE)}`] : ['Find a Store', null],
        ['Grievance Redressal', '/grievance'],
        ['Exercise Your Rights', '/policies/your-rights'],
    ],
    'About Us': [
        ['Our Story', '/about'],
        ['Why Choose Us', '/policies/why-clavira'],
        ['Craftsmanship', '/craftsmanship'],
        ['Contact Us', '/contact'],
        ['Help & FAQs', '/faq'],
        ['Blog', '/journal'],
        ['Press', '/policies/press'],
        ['Careers', '/policies/careers'],
        ['Offers', '/offers'],
        ['Cookie Policy', '/policies/cookies'],
    ],
    Shop: [
        ['All Jewellery', '/shop'],
        ['New Arrivals', '/new-arrivals'],
        ['Rings', '/category/rings'],
        ['Necklaces', '/category/necklaces'],
        ['Earrings', '/category/earrings'],
        ['Bridal', '/bridal'],
        ["Men's", '/men'],
        ['Coloured Diamonds', '/coloured-diamonds'],
        ['The Edits', '/collections'],
        ['Powermark', '/powermark'],
        ['NRI Collection', '/nri'],
    ],
    'Clavira Advantage': [
        ['Price Assurance', '/policies/price-assurance'],
        ['Old Gold Exchange', '/gold-exchange'],
        ['Gift Cards', '/gift-cards', 'soon'],
        ['Clavira Privé Club', '/privilege-club', 'soon'],
        ['Gift Video Message', '/gift-message', 'soon'],
        ['Digital Gold', '/digital-gold', 'soon'],
        ['Gold Savings Plan', '/gold-savings-plan', 'soon'],
        ['The Clavira App', '/app', 'soon'],
    ],
    Services: [
        ['Make a New Design', '/custom-design'],
        ['Jewellery Makeover', '/services/makeover'],
        ['Book a Consultation', '/consultation'],
        ['Repair & Restoration', '/services/repair'],
        ['Search with a Photo', '/similar'],
        ['Verify Certificate', '/verify'],
    ],
    'Know Your Jewellery': [
        ['Jewellery Guide', '/guides'],
        ['Diamond Guide', '/guides#diamonds'],
        ['Metal Guide', '/guides#gold'],
        ['Setting Guide', '/guides#settings'],
        ['Gemstones Guide', '/guides#gemstones'],
        ['Gold Rate', '/gold-rate'],
        ['Gold Rate Alert', '/gold-rate-alert'],
        ['Glossary', '/guides#glossary'],
    ],
};

const LEGAL = [
    ['Cyber Security Policy', '/policies/cyber-security'],
    ['Terms & Conditions', '/policies/terms'],
    ['Privacy Notice', '/policies/privacy'],
    ['Disclaimer', '/policies/disclaimer'],
];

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

// Contact and social. Details come from Admin > Settings; until one is
// entered its spot says "Coming soon" and links nowhere (Vikash, 24 Dec:
// "build it in as placeholders"). Never a made-up number or handle.
const ICONS = {
    Call: 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z',
    WhatsApp: 'M3 21l1.7-5A8.5 8.5 0 1112 20.5a8.6 8.6 0 01-4-1L3 21z M9 9c0 3 3 6 6 6l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2L9 9z',
    Email: 'M3 6h18v12H3z M3 7l9 6 9-6',
    Chat: 'M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z',
    Instagram: 'M4 8a4 4 0 014-4h8a4 4 0 014 4v8a4 4 0 01-4 4H8a4 4 0 01-4-4z M12 8.5a3.5 3.5 0 100 7 3.5 3.5 0 000-7z M17 6.8v.1',
    Facebook: 'M14 21v-7.5h2.5l.5-3H14V8.8c0-.9.3-1.5 1.6-1.5H17V4.6A20 20 0 0014.8 4.5C12.6 4.5 11 5.8 11 8.3v2.2H8.5v3H11V21',
    YouTube: 'M3 8.5A3 3 0 015.8 5.6C8 5.4 10 5.3 12 5.3s4 .1 6.2.3A3 3 0 0121 8.5v7a3 3 0 01-2.8 2.9c-2.2.2-4.2.3-6.2.3s-4-.1-6.2-.3A3 3 0 013 15.5z M10 9v6l5-3z',
    X: 'M4 4l16 16 M20 4L4 20',
    LinkedIn: 'M4 4h16v16H4z M8 10v6 M8 7.5v.1 M12 16v-6 M12 12.5c0-1.5 1-2.5 2.3-2.5S16 11 16 12.5V16',
    Pinterest: 'M12 3a9 9 0 00-3.3 17.4c0-.8 0-1.8.2-2.6l1.3-5.4s-.3-.7-.3-1.6c0-1.5.9-2.6 2-2.6.9 0 1.4.7 1.4 1.6 0 1-.6 2.4-.9 3.7-.3 1.1.5 2 1.6 2 1.9 0 3.2-2.4 3.2-5.3 0-2.2-1.5-3.8-4.1-3.8-3 0-4.8 2.2-4.8 4.7 0 .9.3 1.5.7 2',
};
const CFG = window.__CLAVIRA ?? {};
const SOCIAL = CFG.social ?? {};
const openHelp = (e) => { e.preventDefault(); window.dispatchEvent(new Event('clavira:help')); };

function Icon({ name }) {
    return (
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.3" aria-hidden="true">
            <path d={ICONS[name]} strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

/** A round icon button; without an href it is a dim "coming soon" placeholder. */
function RoundIcon({ name, href, onClick }) {
    const cls = 'w-10 h-10 rounded-full border flex items-center justify-center';
    if (!href) {
        return <span title={`${name}: coming soon`} aria-label={`${name}: coming soon`} className={`${cls} border-white/10 text-white/30`}><Icon name={name} /></span>;
    }
    return (
        <a href={href} aria-label={name} onClick={onClick} className={`${cls} border-white/25 text-gold-light hover:border-gold-light`}
            {...(href.startsWith('http') ? { target: '_blank', rel: 'noreferrer' } : {})}>
            <Icon name={name} />
        </a>
    );
}

/** CaratLane-style strip: Call, Chat, WhatsApp, Email. Unset ones say "Coming soon". */
function ContactStrip() {
    const items = [
        ['Call', 'Call', CFG.phone, CFG.phone && `tel:${String(CFG.phone).replace(/[^\d+]/g, '')}`],
        ['Chat', 'Chat', 'Ask us anything', '#help'],
        ['WhatsApp', 'WhatsApp', CFG.whatsapp && `+${CFG.whatsapp}`, CFG.whatsapp && `https://wa.me/${CFG.whatsapp}`],
        ['Email', 'Email', CFG.email, CFG.email && `mailto:${CFG.email}`],
        ['Chat', 'Write to us', 'Send us a message', '/contact'],
    ];
    return (
        <div className="border-t border-white/10 mt-14 pt-8 grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-6">
            {items.map(([icon, label, value, href]) => (
                <div key={label} className="flex items-center gap-3">
                    <RoundIcon name={icon} href={href || null} onClick={href === '#help' ? openHelp : undefined} />
                    <span>
                        <span className="block text-[10px] uppercase tracking-[0.2em] text-gold-light">{label}</span>
                        {href && href !== '#help' && href.startsWith('/')
                            ? <Link to={href} className="text-sm text-white/75 hover:text-gold-light">{value}</Link>
                            : <span className={`text-sm ${value ? 'text-white/75' : 'text-white/40 italic'}`}>{value || 'Coming soon'}</span>}
                    </span>
                </div>
            ))}
        </div>
    );
}

/** Registered company details under the logo (CaratLane style). */
function CompanyBlock() {
    const co = CFG.company ?? {};
    return (
        <div className="mt-6 text-xs leading-relaxed text-white/50">
            {co.name || co.address || co.cin ? (
                <>
                    {co.name && <p className="text-white/70">{co.name}</p>}
                    {co.address && <p>{co.address}</p>}
                    {co.cin && <p>CIN: {co.cin}</p>}
                </>
            ) : (
                <p className="italic">Registered company details: coming soon</p>
            )}
        </div>
    );
}

const PAYMENTS = ['UPI', 'Visa', 'Mastercard', 'RuPay', 'Net Banking', 'Wallets'];

export default function Footer() {
    return (
        <>
        <div aria-hidden="true" className="foil-border mt-24" />
        {/* Deep maroon, the product backdrop's colour (Tanishq-style footer). */}
        <footer className="bg-[radial-gradient(120%_90%_at_50%_0%,#4a1820_0%,#2a0c11_55%,#16070a_100%)] text-white/80">
            <div className="max-w-7xl mx-auto px-4 lg:px-8 py-16">
                <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-8 gap-x-6 gap-y-12">
                    <div className="col-span-2 md:col-span-3 xl:col-span-2">
                        <Logo light />
                        <CompanyBlock />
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
                                {links.map(([label, to, soon]) => (
                                    <li key={label}>
                                        {!to ? (
                                            <span className="text-sm text-white/45">{label} <span className="italic text-white/35">(coming soon)</span></span>
                                        ) : to.startsWith('http') ? (
                                            <a href={to} target="_blank" rel="noreferrer" className="text-sm text-white/70 hover:text-gold-light transition-colors">{label}</a>
                                        ) : (
                                            <Link to={to} className="text-sm text-white/70 hover:text-gold-light transition-colors">
                                                {label}{soon && <span className="ml-1.5 text-[9px] uppercase tracking-[0.14em] text-gold-light/70 border border-gold-light/30 px-1 py-px align-middle">Soon</span>}
                                            </Link>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    ))}
                </div>

                <ContactStrip />

                <div className="border-t border-white/10 mt-8 pt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                    <h3 className="font-display text-2xl text-white/90">Social</h3>
                    <div className="flex gap-3">
                        {['Instagram', 'Facebook', 'YouTube', 'X', 'LinkedIn', 'Pinterest'].map((name) => <RoundIcon key={name} name={name} href={SOCIAL[name] ?? null} />)}
                    </div>
                    {Object.keys(SOCIAL).length === 0 && <span className="text-sm text-white/40 italic">Coming soon</span>}
                </div>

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
                    <nav aria-label="Legal" className="flex flex-wrap gap-x-5 gap-y-2 text-xs">
                        {LEGAL.map(([label, to]) => <Link key={to} to={to} className="text-white/65 hover:text-gold-light">{label}</Link>)}
                    </nav>
                </div>
            </div>
        </footer>
        </>
    );
}
