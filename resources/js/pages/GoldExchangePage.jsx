import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api';
import Reveal from '../components/Reveal';
import ExchangePanel from '../components/ExchangePanel';
import { POLICIES } from '../policies';

/** Old gold exchange: the calculator on its own page, linked from the main menu. */
export default function GoldExchangePage() {
    const [rate, setRate] = useState(null);
    useEffect(() => { api.get('/gold-rate').then(({ data }) => setRate(data.gold_rate)).catch(() => {}); }, []);
    const terms = POLICIES.exchange.sections;

    return (
        <div className="max-w-6xl mx-auto px-4 lg:px-8 py-16 md:py-20">
            <Reveal className="text-center mb-10">
                <p className="eyebrow text-gold-ink mb-3">Gold Exchange</p>
                <h1 className="font-display text-4xl md:text-5xl">Calculate Your Old Gold Value</h1>
                <p className="mt-3 text-charcoal/60 italic font-display text-lg">Find out what your old gold is worth, at today&rsquo;s rate.</p>
            </Reveal>
            <Reveal><ExchangePanel rate={rate} /></Reveal>

            <section className="mt-16 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                {terms.map(([title, body]) => (
                    <div key={title} className="border border-gold/20 bg-ivory/70 p-6">
                        <h2 className="font-display text-xl mb-2">{title}</h2>
                        <p className="text-sm text-charcoal/75 leading-relaxed">{body}</p>
                    </div>
                ))}
            </section>
            <p className="text-center mt-10 text-sm">
                <Link to="/policies/exchange" className="text-gold-ink underline">Full exchange &amp; buy-back promise</Link>
                <span className="mx-3 text-charcoal/30">·</span>
                <Link to="/contact" className="text-gold-ink underline">Book an exchange visit</Link>
            </p>
        </div>
    );
}
