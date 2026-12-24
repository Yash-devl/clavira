import { useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api from '../api';

/** Target of the signed link in Clavira's marketing emails. Asks before acting, so mail scanners can't unsubscribe people. */
export default function UnsubscribePage() {
    const [params] = useSearchParams();
    const e = params.get('e') ?? '';
    const s = params.get('s') ?? '';
    const [msg, setMsg] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    const go = async () => {
        setBusy(true);
        try {
            const { data } = await api.post('/unsubscribe', { e, s });
            setMsg(data.message);
        } catch (err) {
            setError(err.response?.data?.message ?? 'Something went wrong. Please try again.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <main className="max-w-xl mx-auto px-4 py-24 text-center">
            <p className="eyebrow text-gold-ink mb-3">Email preferences</p>
            <h1 className="font-display text-4xl">Unsubscribe</h1>
            {!e || !s ? (
                <p className="mt-6 text-charcoal/70">Please use the unsubscribe link at the foot of a Clavira email.</p>
            ) : msg ? (
                <p className="mt-6 text-gold-ink">{msg}</p>
            ) : (
                <>
                    <p className="mt-6 text-charcoal/70 leading-relaxed">
                        Stop all Clavira marketing emails to <strong>{e}</strong>: the newsletter, &ldquo;notify me&rdquo; updates,
                        gold-rate alerts and offers. Emails about your orders are not affected.
                    </p>
                    <button onClick={go} disabled={busy} className="btn-gold mt-8">{busy ? 'Please wait…' : 'Unsubscribe'}</button>
                    {error && <p className="mt-4 text-maroon text-sm">{error}</p>}
                </>
            )}
        </main>
    );
}
