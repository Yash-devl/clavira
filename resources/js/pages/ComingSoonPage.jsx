import { useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api';

/**
 * Services Vikash wants (24 Dec 2026) that are not running yet. Each page only
 * says what is coming, in Clavira's own words, and takes an email to tell the
 * shopper when it launches. No prices, payments, deposits or benefits are
 * promised until their terms are set.
 */
export const COMING_SOON = {
    'gift-cards': {
        title: 'Clavira Gift Cards',
        intro: 'Let them choose the piece they love.',
        body: 'Clavira gift cards are on their way. Leave your email and we will tell you as soon as they are available.',
    },
    'privilege-club': {
        title: 'Clavira Privé',
        intro: 'Our members’ circle for those who love fine jewellery.',
        body: 'Clavira Privé, our members’ club, is being prepared. Leave your email and we will tell you when it opens and what members receive.',
    },
    app: {
        title: 'The Clavira App',
        intro: 'Clavira, in your pocket.',
        body: 'Our mobile app is in the works. Leave your email and we will tell you when it is ready to download.',
    },
    'gift-message': {
        title: 'Gift Video Message',
        intro: 'Say it in your own voice, with the piece you give.',
        body: 'Soon you will be able to add a personal video message to a gift. Leave your email and we will tell you when it is available.',
    },
    'digital-gold': {
        title: 'Clavira Digital Gold',
        intro: 'Coming soon.',
        body: 'Digital gold is not available from Clavira yet, and we are not accepting any money for it. Leave your email and we will tell you if and when it launches, with its full terms.',
    },
    'gold-savings-plan': {
        title: 'Gold Savings Plan',
        intro: 'Coming soon.',
        body: 'A monthly gold savings plan is not available from Clavira yet, and we are not accepting any instalments or deposits for it. Leave your email and we will tell you if and when it launches, with its full terms.',
    },
};

export default function ComingSoonPage({ slug }) {
    const page = COMING_SOON[slug];
    const [email, setEmail] = useState('');
    const [msg, setMsg] = useState('');
    const [busy, setBusy] = useState(false);

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true);
        try {
            await api.post('/newsletter', { email, source: `interest:${slug}` });
            setMsg('Thank you. We will email you when it launches.');
        } catch {
            setMsg('Please enter a valid email.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Coming soon</p>
                <h1 className="font-display text-4xl md:text-5xl">{page.title}</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto">{page.intro}</p>
            </section>
            <section className="max-w-xl mx-auto px-4 py-16 text-center">
                <p className="text-charcoal/75 leading-relaxed">{page.body}</p>
                {msg ? (
                    <p className="mt-8 text-gold-ink">{msg}</p>
                ) : (
                    <form onSubmit={submit} className="mt-8 flex max-w-md mx-auto">
                        <input type="email" required value={email} onChange={(e) => setEmail(e.target.value)} aria-label="Your email address" placeholder="Your email"
                            className="flex-1 min-w-0 border border-gold/40 focus:border-gold bg-white/70 px-4 py-3 text-sm" />
                        <button disabled={busy} className="btn-gold !px-6">Notify me</button>
                    </form>
                )}
                <p className="mt-4 text-xs text-charcoal/55">We use your email only to tell you about Clavira; ask us through the Contact page to be removed at any time.</p>
                <Link to="/shop" className="inline-block mt-10 text-[11px] uppercase tracking-[0.18em] text-gold-ink hover:underline">Browse the collection →</Link>
            </section>
        </main>
    );
}
