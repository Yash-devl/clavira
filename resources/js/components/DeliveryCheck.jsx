import { useEffect, useState } from 'react';
import api from '../api';

const fmt = (d) => new Date(d + 'T00:00:00').toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });

/**
 * Check delivery by pincode (BVC Logistics). Renders nothing until staff have
 * uploaded BVC's pincode list, so no date is ever made up.
 */
export default function DeliveryCheck({ slug }) {
    const [available, setAvailable] = useState(false);
    const [pin, setPin] = useState(() => localStorage.getItem('clv_pin') ?? '');
    const [res, setRes] = useState(null);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        api.get('/delivery/check').then(({ data }) => setAvailable(data.available)).catch(() => {});
    }, []);

    if (!available) return null;

    const check = async (e) => {
        e.preventDefault();
        setBusy(true);
        try {
            const { data } = await api.get('/delivery/check', { params: { pincode: pin, product: slug } });
            setRes(data);
            localStorage.setItem('clv_pin', pin);
        } catch (err) {
            setRes({ error: err.response?.data?.message ?? 'Could not check right now.' });
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="mt-6 border border-gold/25 bg-ivory/80 p-4">
            <form onSubmit={check} className="flex items-center gap-2">
                <label htmlFor="pdp-pin" className="text-[11px] uppercase tracking-[0.18em] text-charcoal/70 shrink-0">Check delivery</label>
                <input id="pdp-pin" inputMode="numeric" maxLength={6} value={pin} onChange={(e) => setPin(e.target.value.replace(/\D/g, ''))}
                    placeholder="Pincode" className="min-w-0 flex-1 border-b border-gold/40 bg-transparent px-1 py-1.5 text-sm focus:outline-none focus:border-gold" />
                <button disabled={busy || pin.length !== 6} className="text-[11px] uppercase tracking-[0.18em] text-gold-ink disabled:opacity-40">{busy ? '…' : 'Check'}</button>
            </form>
            <div aria-live="polite" className="text-sm mt-2 empty:hidden">
                {res?.error && <p className="text-maroon">{res.error}</p>}
                {res?.serviceable === false && <p className="text-charcoal/75">Our courier doesn&rsquo;t deliver to {pin} yet. <a href="/contact" className="text-gold-ink underline">Ask us</a> about other options.</p>}
                {res?.serviceable && (
                    <p className="text-charcoal/80">
                        Delivers to {res.pincode} between <strong>{fmt(res.from)}</strong> and <strong>{fmt(res.to)}</strong>, fully insured
                        {res.made_to_order ? ' (made to order)' : ''}.
                    </p>
                )}
            </div>
        </div>
    );
}
