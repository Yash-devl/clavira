import { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { formatPrice, rateDateLabel } from '../format';

// Old-gold exchange estimator. Values are computed against the published rate of
// the day and are explicitly indicative — real value is struck after purity and
// weight verification, exactly as the exchange policy states.
//
// The two outcomes restate promises that already exist on the site
// (policies.js `exchange`): zero making-charge deduction when exchanging toward
// a new Clavira piece, and up to 98% of gold value on buy-back. Nothing new is
// promised here.

// Karat chips, Tanishq-style. 9kt has no published rate of its own, so it is
// valued at its gold content (37.5%) of the 24kt rate.
const PURITIES = [
    [24, '24K', 'rate_24k'],
    [22, '22K', 'rate_22k'],
    [18, '18K', 'rate_18k'],
    [14, '14K', 'rate_14k'],
    [9, '9K', null],
];

function rateFor(rate, k) {
    if (!rate) return null;
    const key = PURITIES.find(([p]) => p === k)?.[2];
    if (key && rate[key] > 0) return Number(rate[key]);
    return rate.rate_24k > 0 ? Number(rate.rate_24k) * (k === 9 ? 0.375 : k / 24) : null;
}

const BUYBACK_SHARE = 0.98;

export default function ExchangeCalculator({ rate, className = '', bare = false }) {
    const [weight, setWeight] = useState('');
    const [purity, setPurity] = useState(22);
    // Website plan task 18: gold bought elsewhere is accepted after a purity
    // test and weighing, at 98% of the TESTED value, so it gets one estimate.
    const [origin, setOrigin] = useState('clavira');

    // "I don't know my karatage": show the span from 14K to 22K, the purities
    // most old jewellery falls between, until the purity test settles it.
    const [unknown, setUnknown] = useState(false);
    const perGram = useMemo(() => rateFor(rate, purity), [rate, purity]);

    const grams = parseFloat(weight);
    const valid = Number.isFinite(grams) && grams > 0 && perGram > 0;
    const goldValue = valid ? grams * perGram : 0;
    const low = valid ? grams * (rateFor(rate, 14) ?? 0) : 0;
    const high = valid ? grams * (rateFor(rate, 22) ?? 0) : 0;
    const money = (share) => (!valid ? '—' : unknown
        ? `${formatPrice(low * share)} – ${formatPrice(high * share)}`
        : formatPrice(goldValue * share));

    return (
        <div className={`border border-gold/25 bg-ivory ${className}`}>
            <div className="p-7 lg:p-9">
                {!bare && (<>
                <p className="eyebrow text-gold-ink mb-3">Old Gold Exchange</p>
                <h3 className="font-display text-2xl md:text-3xl leading-tight">
                    What is your old gold worth today?
                </h3>
                <p className="text-sm text-charcoal/60 mt-3 leading-relaxed max-w-md">
                    Enter the weight and purity of your existing jewellery for an instant estimate
                    at today&rsquo;s published rate.
                </p>
                </>)}

                <fieldset className={bare ? '' : 'mt-7'}>
                    <legend className="block text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mb-2">Karatage</legend>
                    <div className="grid grid-cols-5 gap-2">
                        {PURITIES.map(([k, label]) => (
                            <button
                                key={k}
                                type="button"
                                disabled={unknown}
                                onClick={() => setPurity(k)}
                                aria-pressed={!unknown && purity === k}
                                className={`py-2.5 text-sm font-display border rounded-lg transition-colors disabled:opacity-40 ${!unknown && purity === k ? 'border-gold bg-gold text-white' : 'border-gold/35 bg-white text-charcoal hover:border-gold'}`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                    <label className="flex items-center gap-2 mt-3 text-[13px] text-charcoal/70 cursor-pointer">
                        <input type="checkbox" checked={unknown} onChange={(e) => setUnknown(e.target.checked)} className="accent-[var(--color-gold)] w-4 h-4" />
                        I don&rsquo;t know my karatage
                    </label>
                </fieldset>

                <label className="block mt-6">
                    <span className="block text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mb-2">Weight</span>
                    <span className="flex items-center border border-gold/30 focus-within:border-gold bg-white rounded-lg">
                        <input
                            type="number"
                            inputMode="decimal"
                            min="0"
                            step="0.01"
                            value={weight}
                            onChange={(e) => setWeight(e.target.value)}
                            placeholder="e.g. 11.5"
                            className="flex-1 min-w-0 px-4 py-3 bg-transparent focus:outline-none"
                        />
                        <span className="px-4 text-gold-ink font-display">g</span>
                    </span>
                    <span className="block text-[11px] text-charcoal/55 mt-1.5">Net gold weight, without stones</span>
                </label>

                {perGram > 0 && !unknown && (
                    <p className="text-[11px] uppercase tracking-[0.15em] text-charcoal/60 mt-4">
                        {PURITIES.find(([k]) => k === purity)?.[1]} rate{rateDateLabel(rate) ? ` for ${rateDateLabel(rate)}` : ''} ·{' '}
                        <span className="text-gold">{formatPrice(perGram)}/g</span>
                    </p>
                )}
            </div>

            <div className="px-7 lg:px-9 pb-6 flex flex-wrap items-center gap-2">
                <span className="text-[11px] uppercase tracking-[0.18em] text-charcoal/60 mr-1">Bought from</span>
                {[['clavira', 'Clavira'], ['elsewhere', 'Another jeweller']].map(([v, l]) => (
                    <button key={v} type="button" onClick={() => setOrigin(v)} aria-pressed={origin === v}
                        className={`text-[11px] uppercase tracking-[0.16em] px-3 py-1.5 border ${origin === v ? 'border-gold bg-gold text-white' : 'border-gold/30 text-charcoal/70'}`}>
                        {l}
                    </button>
                ))}
            </div>

            {origin === 'elsewhere' ? (
                <div className="border-t border-gold/20 bg-white text-center py-7 px-4">
                    <p className={`font-display text-gold ${unknown ? "text-lg md:text-xl" : "text-2xl md:text-3xl"}`}>
                        {money(BUYBACK_SHARE)}
                    </p>
                    <p className="text-[10px] uppercase tracking-[0.18em] text-charcoal/60 mt-2">Estimated value</p>
                    <p className="text-[11px] text-charcoal/60 mt-1.5 max-w-sm mx-auto">
                        98% of the tested gold value. We weigh and test the purity in front of you; this estimate becomes final only after that test.
                    </p>
                </div>
            ) : (
            <div className="grid grid-cols-2 gap-px bg-gold/20 border-t border-gold/20">
                <div className="bg-white text-center py-7 px-4">
                    <p className={`font-display text-gold ${unknown ? "text-base md:text-lg" : "text-2xl md:text-3xl"}`}>
                        {money(1)}
                    </p>
                    <p className="text-[10px] uppercase tracking-[0.18em] text-charcoal/60 mt-2">
                        Exchange value
                    </p>
                    <p className="text-[11px] text-charcoal/60 mt-1.5">For a new Clavira piece, no making-charge deduction</p>
                </div>
                <div className="bg-white text-center py-7 px-4">
                    <p className={`font-display text-charcoal ${unknown ? "text-base md:text-lg" : "text-2xl md:text-3xl"}`}>
                        {money(BUYBACK_SHARE)}
                    </p>
                    <p className="text-[10px] uppercase tracking-[0.18em] text-charcoal/60 mt-2">
                        Sell-back value
                    </p>
                    <p className="text-[11px] text-charcoal/60 mt-1.5">Up to 98% of gold value</p>
                </div>
            </div>
            )}

            <div className="px-7 lg:px-9 py-6 border-t border-gold/15">
                <p className="text-[11px] text-charcoal/60 leading-relaxed">
                    Indicative only. Final value is confirmed after purity and weight verification,
                    and references your BIS hallmark and the published rate of the day.
                </p>
                <Link to="/policies/exchange" className="btn-outline !py-2.5 !px-5 mt-5 inline-block">
                    How exchange works
                </Link>
            </div>
        </div>
    );
}
