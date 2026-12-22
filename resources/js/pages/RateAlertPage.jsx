import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api from '../api';
import { formatPrice, rateDateLabel } from '../format';

// Gold-rate reminder (website plan task 19). One message when the rate
// reaches or falls below the target, then it switches off.
export default function RateAlertPage() {
    const [params] = useSearchParams();
    const stopToken = params.get('stop');
    const [rate, setRate] = useState(null);
    const [form, setForm] = useState({ name: '', email: '', karat: '22', target_rate: '', consent: false, weekly_updates: false, offers: false });
    const [msg, setMsg] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        window.scrollTo(0, 0);
        api.get('/gold-rate').then(({ data }) => setRate(data.gold_rate)).catch(() => {});
        if (stopToken) {
            api.post(`/rate-alerts/${stopToken}/stop`).then(({ data }) => setMsg(data.message)).catch(() => setError('That link has expired.'));
        }
    }, [stopToken]);

    const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }));
    const current = rate ? rate[form.karat === '24' ? 'rate_24k' : 'rate_22k'] : null;

    const submit = async (e) => {
        e.preventDefault();
        setBusy(true); setError('');
        try {
            const { data } = await api.post('/rate-alerts', { ...form, channel: 'email' });
            setMsg(data.message);
        } catch (err) {
            const res = err.response?.data;
            setError(res?.errors ? Object.values(res.errors)[0][0] : 'Something went wrong. Please try again.');
        } finally {
            setBusy(false);
        }
    };

    const input = 'w-full mt-2 border border-gold/30 focus:border-gold px-4 py-3 bg-white';
    const label = 'text-[11px] uppercase tracking-[0.18em] text-charcoal/60';

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Gold Rate Alert</p>
                <h1 className="font-display text-4xl md:text-5xl">Tell me when gold reaches my price</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto">Pick 22K or 24K and a target. We send one message when the published rate reaches it or falls below, then the alert switches off.</p>
            </section>

            <section className="py-16 px-4">
                <div className="max-w-xl mx-auto">
                    {msg ? (
                        <div className="text-center border border-gold/30 bg-white/70 p-12">
                            <p className="font-display text-2xl">{msg}</p>
                        </div>
                    ) : (
                        <form onSubmit={submit} className="border border-gold/25 bg-white/70 p-6 md:p-10 space-y-5">
                            <div className="grid grid-cols-2 gap-5">
                                <label className="block"><span className={label}>Gold</span>
                                    <select value={form.karat} onChange={set('karat')} className={input}>
                                        <option value="22">22K</option><option value="24">24K</option>
                                    </select>
                                </label>
                                <label className="block"><span className={label}>Target (₹ per gram) *</span>
                                    <input required type="number" min="1000" step="1" value={form.target_rate} onChange={set('target_rate')} className={input} />
                                </label>
                            </div>
                            {current && (
                                <p className="text-xs text-charcoal/60">
                                    {form.karat}K now: <span className="text-gold-ink">{formatPrice(current)}/g</span>, rate for {rateDateLabel(rate, true)}
                                </p>
                            )}
                            <label className="block"><span className={label}>Name</span><input value={form.name} onChange={set('name')} className={input} /></label>
                            <label className="block"><span className={label}>Email *</span><input required type="email" value={form.email} onChange={set('email')} className={input} /></label>

                            <div className="space-y-3 text-sm text-charcoal/75">
                                <label className="flex gap-3 items-start"><input type="checkbox" required checked={form.consent} onChange={set('consent')} className="mt-1 accent-[#b08d57]" />
                                    I agree to receive this one alert by email. *</label>
                                <label className="flex gap-3 items-start"><input type="checkbox" checked={form.weekly_updates} onChange={set('weekly_updates')} className="mt-1 accent-[#b08d57]" />
                                    Also send me a weekly gold-rate update.</label>
                                <label className="flex gap-3 items-start"><input type="checkbox" checked={form.offers} onChange={set('offers')} className="mt-1 accent-[#b08d57]" />
                                    Also send me Clavira offers.</label>
                            </div>
                            <p className="text-[11px] text-charcoal/55">WhatsApp alerts are coming soon.</p>

                            {error && <p className="text-sm text-maroon">{error}</p>}
                            <button type="submit" disabled={busy} className="btn-gold w-full">{busy ? 'Saving…' : 'Set my alert'}</button>
                        </form>
                    )}
                </div>
            </section>
        </main>
    );
}
