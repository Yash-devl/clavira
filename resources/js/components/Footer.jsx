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
// references): shop, customer care, about, policies.
const LINKS = {
    Shop: [
        ['All Jewellery', '/shop'],
        ['New Arrivals', '/new-arrivals'],
        ['Rings', '/category/rings'],
        ['Necklaces', '/category/necklaces'],
        ['Bangles', '/category/bangles'],
        ['Bridal', '/bridal'],
        ["Men's", '/men'],
        ['Coloured Diamonds', '/coloured-diamonds'],
        ['The Edits', '/collections'],
        ['NRI Collection', '/nri'],
    ],
    'Customer Care': [
        ["Today's Gold Rate", '/gold-rate'],
        ['Gold Rate Alert', '/gold-rate-alert'],
        ['Make a New Design', '/custom-design'],
        ['Jewellery Makeover', '/services/makeover'],
        ['Repair & Restoration', '/services/repair'],
        ['Offers', '/offers'],
        ['Verify Certificate', '/verify'],
        ['Track Your Order', '/account/orders'],
    ],
    About: [
        ['About Clavira', '/about'],
        ['Craftsmanship', '/craftsmanship'],
        ['Care, News & Events', '/journal'],
        ['Help & FAQs', '/faq'],
        ['Book a Consultation', '/consultation'],
        ['Contact Us', '/contact'],
    ],
    Policies: [
        ['Shipping', '/policies/shipping'],
        ['Returns & Exchange', '/policies/returns'],
        ['Exchange & Buy-back', '/policies/exchange'],
        ['Privacy', '/policies/privacy'],
        ['Terms', '/policies/terms'],
        ['Cookie Policy', '/policies/cookies'],
    ],
};

// Contact row. A number still at its placeholder (+91 90000 00000) is not shown:
// a customer must never be given a number that doesn't ring.
const CONTACT = (() => {
    const c = window.__CLAVIRA ?? {};
    const real = (v) => v && !/0{9}$/.test(String(v).replace(/\D/g, ''));
    return [
        real(c.phone) && ['Call', c.phone, `tel:${String(c.phone).replace(/\s/g, '')}`],
        real(c.whatsapp) && ['WhatsApp', `+${c.whatsapp}`, `https://wa.me/${c.whatsapp}`],
        c.email && ['Email', c.email, `mailto:${c.email}`],
    ].filter(Boolean);
})();

export default function Footer() {
    return (
        <>
        <div aria-hidden="true" className="foil-border mt-24" />
        <footer className="bg-charcoal text-white/80">
            <div className="max-w-7xl mx-auto px-4 lg:px-8 py-16">
                <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-x-8 gap-y-12">
                    <div className="col-span-2">
                        <Logo light />
                        <p className="mt-6 max-w-md text-sm leading-relaxed text-white/60">
                            Heritage shaped by master craftsmanship, and brilliance refined into a curated
                            collection of exceptional jewellery. Crafted for the discerning few.
                        </p>
                        <div className="flex flex-wrap gap-x-6 gap-y-2 mt-6 text-[11px] uppercase tracking-[0.2em] text-gold-light">
                            <span>BIS Hallmarked</span>
                            <span>IGI Certified</span>
                            <span>Est. in Excellence</span>
                        </div>
                        <div className="mt-8 max-w-sm">
                            <Newsletter />
                        </div>
                    </div>

                    {Object.entries(LINKS).map(([title, links]) => (
                        <nav key={title} aria-label={title}>
                            <h3 className="eyebrow text-gold-ink mb-5">{title}</h3>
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
                    <div className="border-t border-white/10 mt-14 pt-8 flex flex-wrap gap-x-10 gap-y-4">
                        {CONTACT.map(([label, value, href]) => (
                            <a key={label} href={href} className="group" {...(href.startsWith('http') ? { target: '_blank', rel: 'noreferrer' } : {})}>
                                <span className="block text-[10px] uppercase tracking-[0.2em] text-gold-light">{label}</span>
                                <span className="text-sm text-white/75 group-hover:text-gold-light">{value}</span>
                            </a>
                        ))}
                    </div>
                )}

                <div className="border-t border-white/10 mt-14 pt-8 grid gap-4 md:flex md:items-center md:justify-between">
                    <p className="text-xs text-white/55">
                        © {new Date().getFullYear()} Clavira. All rights reserved.
                        <CookieSettingsLink />
                    </p>
                    <p className="text-xs text-white/55 max-w-xl">
                        Designs shown are curated references; final creations may vary with customization.
                        Lab-grown diamonds standard; natural diamonds available on request.
                    </p>
                </div>
            </div>
        </footer>
        </>
    );
}
