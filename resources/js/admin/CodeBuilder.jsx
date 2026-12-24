import { useEffect, useState } from 'react';
import api from '../api';
import { inputCls } from './ui';

// Product code builder from the owners' master sheet (Category_Master):
// [category]-[sub-category]-[type]-[purity + colour]-[serial], e.g.
// RG-ENG-SOL-18Y-0001. Picks the next free serial for that prefix.
const COLOUR = { yellow: 'Y', white: 'W', rose: 'R' };

export default function CodeBuilder({ form, onCode }) {
    const [tree, setTree] = useState(null);
    const [cat, setCat] = useState('');
    const [sub, setSub] = useState('');
    const [type, setType] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        api.get('/admin/product-codes').then(({ data }) => setTree(data.codes)).catch(() => {});
    }, []);

    if (!tree) return null;

    const subs = cat ? Object.keys(tree[cat] ?? {}) : [];
    const types = cat && sub ? tree[cat][sub] ?? [] : [];
    const picked = types.find(([t]) => t === type);
    const metal = form.metal_type === 'silver' ? 'SLV' : `${form.default_purity}${COLOUR[form.default_metal] ?? 'Y'}`;
    const prefix = picked ? `${picked[1]}-${metal}` : null;

    const generate = async () => {
        setBusy(true);
        try {
            const { data } = await api.get('/admin/product-codes/next', { params: { prefix } });
            onCode(data.code, picked[2]);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="md:col-span-3 border border-gold/20 bg-ivory/60 p-4">
            <p className="text-[11px] uppercase tracking-[0.16em] text-charcoal/60 mb-3">Build a product code from the master sheet</p>
            <div className="grid md:grid-cols-4 gap-3 items-end">
                <select value={cat} onChange={(e) => { setCat(e.target.value); setSub(''); setType(''); }} className={inputCls} aria-label="Code category">
                    <option value="">Category…</option>
                    {Object.keys(tree).map((c) => <option key={c}>{c}</option>)}
                </select>
                <select value={sub} onChange={(e) => { setSub(e.target.value); setType(''); }} disabled={!cat} className={inputCls} aria-label="Code sub-category">
                    <option value="">Sub-category…</option>
                    {subs.map((s) => <option key={s}>{s}</option>)}
                </select>
                <select value={type} onChange={(e) => setType(e.target.value)} disabled={!sub} className={inputCls} aria-label="Code product type">
                    <option value="">Type…</option>
                    {types.map(([t, code]) => <option key={code} value={t}>{t} ({code})</option>)}
                </select>
                <button type="button" disabled={!prefix || busy} onClick={generate} className="btn-gold !py-2.5 disabled:opacity-40">
                    {prefix ? `Use ${prefix}-####` : 'Pick a type'}
                </button>
            </div>
        </div>
    );
}
