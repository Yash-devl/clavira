import { Link } from 'react-router-dom';
import ExchangeCalculator from './ExchangeCalculator';

/** "Calculate Your Old Gold Value": photo panel + calculator (Tanishq-style). */
export default function ExchangePanel({ rate }) {
    return (
        <div className="grid md:grid-cols-[2fr_3fr] overflow-hidden rounded-md border border-gold/25 shadow-sm bg-ivory">
            <div className="relative min-h-[340px] md:min-h-full">
                <img src="/images/catalog/d2-necklace-07.jpg" alt="" loading="lazy" className="absolute inset-0 w-full h-full object-cover object-top" />
                <div className="absolute inset-0 bg-gradient-to-t from-black/90 via-black/45 via-45% to-transparent" />
                <div className="absolute inset-x-0 bottom-0 p-6 text-white">
                    <p className="font-display text-2xl leading-snug">Your old gold, <em className="text-gold-light">honestly</em> valued.</p>
                    <p className="mt-2 text-sm text-white/75 italic">No making-charge deduction when you exchange Clavira gold, at the rate we publish every morning.</p>
                    <Link to="/gold-rate" className="inline-block mt-4 text-[11px] uppercase tracking-[0.18em] text-gold-light hover:underline">Today&rsquo;s gold rate →</Link>
                </div>
            </div>
            <ExchangeCalculator rate={rate} className="!border-0" bare />
        </div>
    );
}
