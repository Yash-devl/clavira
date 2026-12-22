const inr = new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    maximumFractionDigits: 0,
});

export const formatPrice = (value) => inr.format(value ?? 0);

export const metalLabel = { yellow: 'Yellow Gold', white: 'White Gold', rose: 'Rose Gold' };

export const diamondLabel = {
    lab_grown: 'Lab-Grown Diamond',
    natural: 'Natural Diamond',
    polki: 'Uncut Polki',
    none: 'Pure Gold',
};

// The day a gold rate is for: its rate_date (e.g. IBJA's publication day),
// falling back to when it was published. Shown wherever the rate is, because
// on weekends and holidays the last rate carries on.
export function rateDateLabel(rate, withYear = false) {
    const raw = rate?.rate_date ?? rate?.effective_at;
    if (!raw) return null;
    const d = new Date(String(raw).slice(0, 10) + 'T00:00:00');
    if (Number.isNaN(d.getTime())) return null;
    return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', ...(withYear ? { year: 'numeric' } : {}) });
}
