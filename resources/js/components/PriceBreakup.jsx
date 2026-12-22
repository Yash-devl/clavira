import { useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import { formatPrice, rateDateLabel } from '../format';

const GST_RATE = window.__CLAVIRA?.gst_rate ?? 0.03; // from config(clavira.gst_rate), single source of truth

/**
 * Collapsible price transparency panel (Angara-style "Price Breakup").
 *
 * `price` is the SELECTED item value excluding GST — base_price plus the chosen
 * variant's delta.
 *
 * Rule: show only figures that were actually entered for the product. This
 * panel used to value gold at today's rate and print whatever was left over as
 * "Diamond / stone value". That remainder was never entered by anyone: when gold
 * rose, the "diamond" figure fell and the total stayed the same, which is a
 * claim about the piece that isn't true. So nothing here is derived any more.
 *
 * The stored gold / stone / making figures are per PRODUCT, so they are shown
 * as an itemisation only when they add up to the selected price (no variant
 * delta in play). Otherwise the panel shows item value + GST + total, plus the
 * entered gross weight as a plain detail.
 */
export default function PriceBreakup({ price, components = {}, quote = null }) {
    const [open, setOpen] = useState(false);
    const gst = Math.round(price * GST_RATE);
    const total = price + gst;

    const { metal_value, making_charge, stone_value, gross_weight_g } = components;

    const entered = [
        ['Gold value', metal_value],
        ['Diamond / stone value', stone_value],
        ['Making charges', making_charge],
    ].filter(([, v]) => typeof v === 'number' && v > 0);

    const sum = entered.reduce((a, [, v]) => a + v, 0);
    let rows = entered.length > 0 && Math.abs(sum - price) <= 1
        ? entered.map(([label, v]) => [label, Math.round(v)])
        : null;

    let weight = gross_weight_g > 0 ? gross_weight_g : null;

    // Pricing engine: every line it calculated, each from an entered figure
    // and the day's rate. These add up to the price by construction.
    if (quote && !quote.on_request) {
        rows = quote.lines.map((l) => [l.label, l.amount, l.note]);
        weight = null;
    }

    return (
        <div className="mt-4 border border-gold/25">
            <button
                onClick={() => setOpen((v) => !v)}
                className="w-full flex items-center justify-between px-4 py-3 text-left"
                aria-expanded={open}
            >
                <span className="text-[11px] uppercase tracking-[0.18em] text-charcoal/70 flex items-center gap-2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" className="text-gold">
                        <path d="M4 7h16M4 12h16M4 17h10" />
                    </svg>
                    Price Breakup
                </span>
                <span className="text-gold text-lg leading-none">{open ? '−' : '+'}</span>
            </button>

            <AnimatePresence initial={false}>
                {open && (
                    <motion.div
                        initial={{ height: 0, opacity: 0 }}
                        animate={{ height: 'auto', opacity: 1 }}
                        exit={{ height: 0, opacity: 0 }}
                        transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
                        className="overflow-hidden"
                    >
                        <div className="px-4 pb-4 text-sm">
                            {(rows || weight) && (
                                <div className="space-y-1.5 pb-3 border-b border-gold/15 mb-3">
                                    {weight && (
                                        <div className="flex justify-between items-baseline gap-4 py-0.5 text-charcoal/60">
                                            <span>Gross weight</span>
                                            <span className="shrink-0">{weight} g</span>
                                        </div>
                                    )}
                                    {rows && rows.map(([label, value, note]) => (
                                        <Row key={label} label={label} value={value} note={note} muted />
                                    ))}
                                </div>
                            )}
                            <Row label="Item value (excl. GST)" value={price} />
                            <Row label="GST (3%)" value={gst} muted />
                            <div className="flex justify-between items-center pt-3 mt-2 border-t border-gold/20">
                                <span className="font-medium">Total payable</span>
                                <span className="font-display text-xl text-gold">{formatPrice(total)}</span>
                            </div>
                            <p className="text-[11px] text-charcoal/60 mt-3 leading-relaxed">
                                {quote
                                    ? `Gold valued at the rate for ${rateDateLabel({ rate_date: quote.rate_date }, true) ?? 'today'}. The price is recalculated at checkout and held for 15 minutes once payment starts.`
                                    : rows
                                    ? 'Final invoice confirmed at order.'
                                    : 'Making charges are included in the item value. Final invoice confirmed at order.'}
                            </p>
                        </div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}

function Row({ label, value, note = null, muted = false }) {
    return (
        <div className="flex justify-between items-baseline gap-4 py-0.5">
            <span className={muted ? 'text-charcoal/60' : 'text-charcoal/80'}>
                {label}
                {note && (
                    <span className="block text-[11px] text-charcoal/60 mt-0.5">{note}</span>
                )}
            </span>
            <span className={`shrink-0 ${muted ? 'text-charcoal/60' : 'text-charcoal'}`}>
                {formatPrice(value)}
            </span>
        </div>
    );
}
