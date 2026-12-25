import { useEffect, useRef, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { POLICIES } from '../policies';

/**
 * Help assistant (handwritten point 10). Free and instant: it answers only
 * from the site's own FAQ and policy copy, so it never makes up a price or a
 * promise. Anything it can't match is handed to a person (consultation,
 * contact, WhatsApp). A paid AI chatbot can replace the matcher later
 * without changing this panel.
 */

// Pages the assistant can point to, with the words that lead there.
const PAGES = [
    { to: '/gold-rate', label: "Today's gold rate", words: 'gold rate today price per gram ibja 22k 24k 18k' },
    { to: '/gold-rate-alert', label: 'Gold-rate alert', words: 'alert remind reminder notify below target weekly update discount' },
    { to: '/policies/exchange', label: 'Exchange & sell back', words: 'exchange old gold sell back buyback trade upgrade' },
    { to: '/services/makeover', label: 'Jewellery makeover', words: 'makeover remake redesign old jewellery melt' },
    { to: '/custom-design', label: 'Make a new design', words: 'custom design bespoke make my design photo idea' },
    { to: '/services/repair', label: 'Repair & resizing', words: 'repair resize resizing broken fix polish' },
    { to: '/consultation', label: 'Book a consultation', words: 'consultation appointment visit call video talk expert' },
    { to: '/verify', label: 'Verify a certificate', words: 'verify certificate igi bis hallmark huid report' },
    { to: '/guides', label: 'Ring size & care guides', words: 'size sizing ring size guide care clean cleaning store' },
    { to: '/similar', label: 'Search with a photo', words: 'photo picture image similar like this same design upload find' },
    { to: '/offers', label: 'Current offers', words: 'offer offers bank discount sale coupon code' },
    { to: '/account', label: 'My orders', words: 'order track tracking status my account login' },
    { to: '/bridal', label: 'Bridal collection', words: 'bridal wedding bride engagement' },
    { to: '/nri', label: 'Shopping from abroad', words: 'nri abroad international overseas usa uk uae currency' },
];

const STOP = new Set('a an and are can do does for from how i in is it me my of on or the to what when where which who why will with you your'.split(' '));

const words = (s) => s.toLowerCase().replace(/[^a-z0-9%]+/g, ' ').split(' ')
    .filter((w) => w.length > 1 && !STOP.has(w))
    .map((w) => w.replace(/(ies|es|s)$/, ''));

// Every question-and-answer the policies hold, with its source page.
const ENTRIES = Object.entries(POLICIES).flatMap(([slug, p]) => p.sections.map(([q, a]) => ({
    q, a, page: { to: slug === 'faq' ? '/faq' : slug === 'about' ? '/about' : `/policies/${slug}`, label: p.title },
    bag: new Set(words(`${q} ${q} ${a} ${p.title}`)),
})));

export function answer(text) {
    const asked = words(text);
    if (!asked.length) return null;
    const score = (bag) => asked.reduce((n, w) => n + (bag.has(w) ? 1 : 0), 0);

    // Most of the question's words must appear in the answer, so "do you sell
    // watches" doesn't land on "sell back" just for sharing one word.
    const best = ENTRIES.map((e) => { const hit = score(e.bag); return { e, hit, s: hit + (e.page.to === '/faq' ? 0.5 : 0) }; })
        .sort((x, y) => y.s - x.s)[0];
    const links = PAGES.map((p) => ({ p, s: score(new Set(words(p.words))) }))
        .filter((x) => x.s > 0).sort((x, y) => y.s - x.s).slice(0, 2).map((x) => x.p);

    if (!best || best.hit < 1 || best.hit / asked.length < 0.6) return links.length ? { text: 'These pages should help:', links } : null;
    return { title: best.e.q, text: best.e.a, links: [best.e.page, ...links.filter((l) => l.to !== best.e.page.to)].slice(0, 3) };
}

const STARTERS = ['How is the price worked out?', 'Exchange my old gold', 'Gold-rate alert', 'Return a piece', 'Ring size'];

export default function HelpAssistant() {
    const { pathname } = useLocation();
    const [open, setOpen] = useState(false);
    const [input, setInput] = useState('');
    const [chat, setChat] = useState([]);
    const end = useRef(null);
    const whatsapp = window.__CLAVIRA?.whatsapp;

    useEffect(() => { end.current?.scrollIntoView({ block: 'end' }); }, [chat, open]);
    useEffect(() => { setOpen(false); }, [pathname]);
    // "Chat with us" links elsewhere (footer) open this panel.
    useEffect(() => {
        const show = () => setOpen(true);
        window.addEventListener('clavira:help', show);
        return () => window.removeEventListener('clavira:help', show);
    }, []);

    if (pathname.startsWith('/admin') || pathname === '/checkout') return null;

    const ask = (q) => {
        const text = q.trim();
        if (!text) return;
        setChat((c) => [...c, { me: true, text }, { reply: answer(text) }]);
        setInput('');
    };

    return (
        <>
            <button
                type="button"
                onClick={() => setOpen((o) => !o)}
                aria-expanded={open}
                aria-controls="help-assistant"
                aria-label={open ? 'Close help' : 'Help'}
                className={`fixed right-5 z-40 flex items-center justify-center gap-2 rounded-full bg-maroon text-ivory shadow-lg w-12 sm:w-auto sm:px-4 h-12 text-sm hover:brightness-110 transition ${whatsapp ? 'bottom-[5.5rem]' : 'bottom-4 sm:bottom-5'}`}
            >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                    <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z" /><path d="M9.5 9.5a2.5 2.5 0 0 1 4.9.7c0 1.6-2.4 2-2.4 3.3M12 16.5h0" />
                </svg>
                <span className="hidden sm:inline">{open ? 'Close' : 'Help'}</span>
            </button>

            {open && (
                <section
                    id="help-assistant"
                    aria-label="Clavira help"
                    className={`fixed right-3 sm:right-5 z-40 w-[calc(100vw-1.5rem)] sm:w-96 max-h-[calc(100dvh-17rem)] lg:max-h-[calc(100dvh-19rem)] flex flex-col rounded-lg bg-ivory text-charcoal shadow-2xl border border-gold/30 ${whatsapp ? 'bottom-[9.5rem]' : 'bottom-20'}`}
                >
                    <header className="px-4 py-3 border-b border-gold/20">
                        <p className="font-display text-lg">Clavira help</p>
                        <p className="text-xs text-charcoal/60">Answers from our FAQ and policies. For anything else, our team will help.</p>
                    </header>

                    <div className="flex-1 overflow-y-auto px-4 py-3 space-y-3 text-sm" aria-live="polite">
                        {chat.length === 0 && (
                            <div className="flex flex-wrap gap-2">
                                {STARTERS.map((s) => (
                                    <button key={s} type="button" onClick={() => ask(s)}
                                        className="rounded-full border border-gold/40 px-3 py-1.5 text-xs hover:bg-gold/10">{s}</button>
                                ))}
                            </div>
                        )}
                        {chat.map((m, i) => m.me ? (
                            <p key={i} className="ml-auto max-w-[85%] w-fit rounded-lg bg-maroon/10 px-3 py-2">{m.text}</p>
                        ) : (
                            <div key={i} className="max-w-[92%] rounded-lg bg-white/70 border border-gold/15 px-3 py-2 space-y-2">
                                {m.reply ? (
                                    <>
                                        {m.reply.title && <p className="font-medium">{m.reply.title}</p>}
                                        <p>{m.reply.text}</p>
                                        <ul className="flex flex-wrap gap-x-4 gap-y-1">
                                            {m.reply.links.map((l) => (
                                                <li key={l.to}><Link to={l.to} className="text-gold-ink underline underline-offset-2">{l.label}</Link></li>
                                            ))}
                                        </ul>
                                    </>
                                ) : (
                                    <p>I couldn't find that in our help pages. Our team can answer it:</p>
                                )}
                                {!m.reply?.title && (
                                    <ul className="flex flex-wrap gap-x-4 gap-y-1">
                                        <li><Link to="/consultation" className="text-gold-ink underline underline-offset-2">Book a consultation</Link></li>
                                        <li><Link to="/contact" className="text-gold-ink underline underline-offset-2">Contact us</Link></li>
                                        {whatsapp && <li><a href={`https://wa.me/${whatsapp}`} target="_blank" rel="noopener noreferrer" className="text-gold-ink underline underline-offset-2">WhatsApp</a></li>}
                                    </ul>
                                )}
                            </div>
                        ))}
                        <div ref={end} />
                    </div>

                    <form onSubmit={(e) => { e.preventDefault(); ask(input); }} className="flex gap-2 border-t border-gold/20 p-3">
                        <label htmlFor="help-q" className="sr-only">Your question</label>
                        <input id="help-q" value={input} onChange={(e) => setInput(e.target.value)} placeholder="Ask about price, exchange, delivery…"
                            className="flex-1 min-w-0 rounded border border-gold/30 bg-white px-3 py-2 text-sm" autoComplete="off" />
                        <button className="btn-gold !py-2 !px-4 text-xs">Ask</button>
                    </form>
                </section>
            )}
        </>
    );
}
