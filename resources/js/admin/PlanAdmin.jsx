import { useEffect, useState } from 'react';
import api from '../api';
import { Card, Field, Money, StatusBadge, inputCls } from './ui';

// Staff screens for the website plan's P2 features: design / makeover
// requests, gold-rate alerts, offers, and care / news / event posts.

const fmt = (d) => (d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');

// Costing with the shop's pricing engine, prefilled from the request.
function CostingPanel({ request, onUse }) {
    const [open, setOpen] = useState(false);
    const [f, setF] = useState({
        metal_type: request.metal === 'silver' ? 'silver' : 'gold',
        purity: request.purity ?? 22,
        net_weight_g: request.approx_weight_g ?? '',
        diamond_type: request.diamond_origin ?? 'none',
        diamond_carats: '', diamond_rate_per_ct: '', making_pct: '', other_stone_value: '',
        rhodium_charge: '', certificate_charge: '', other_charge: '',
    });
    const [quote, setQuote] = useState(null);
    const [err, setErr] = useState('');
    const set = (k) => (e) => setF((x) => ({ ...x, [k]: e.target.value }));

    const run = async () => {
        setErr('');
        try {
            const clean = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null));
            const { data } = await api.post('/admin/pricing/estimate', clean);
            setQuote(data.quote);
        } catch (e) {
            setErr(e.response?.data?.message ?? 'Could not cost it.');
        }
    };

    if (!open) {
        return <button type="button" onClick={() => setOpen(true)} className="text-xs text-gold-ink underline">Cost it with the pricing engine</button>;
    }

    const num = (k, label) => (
        <Field key={k} label={label}><input type="number" min="0" step="any" value={f[k]} onChange={set(k)} className={inputCls} /></Field>
    );

    return (
        <div className="md:col-span-2 border border-gold/25 bg-ivory/60 p-4 space-y-3">
            <p className="text-[11px] uppercase tracking-[0.16em] text-charcoal/60">Costing: today&rsquo;s rate, 12% making unless set, BIS fee, 3% GST</p>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
                <Field label="Metal">
                    <select value={f.metal_type} onChange={set('metal_type')} className={inputCls}><option value="gold">Gold</option><option value="silver">Silver</option></select>
                </Field>
                <Field label="Purity">
                    <select value={f.purity} onChange={set('purity')} disabled={f.metal_type === 'silver'} className={inputCls}>
                        {[24, 22, 18, 14].map((k) => <option key={k} value={k}>{k}kt</option>)}
                    </select>
                </Field>
                {num('net_weight_g', 'Net weight (g)')}
                <Field label="Diamonds">
                    <select value={f.diamond_type} onChange={set('diamond_type')} className={inputCls}>
                        <option value="none">None</option><option value="lab_grown">Lab-grown</option><option value="natural">Natural</option><option value="polki">Polki</option>
                    </select>
                </Field>
                {num('diamond_carats', 'Diamond carats')}
                {num('diamond_rate_per_ct', 'Rate per carat (₹)')}
                {num('other_stone_value', 'Other stones (₹)')}
                {num('making_pct', 'Making % (blank = 12)')}
                {num('rhodium_charge', 'Rhodium (₹)')}
                {num('certificate_charge', 'Certificate (₹)')}
                {num('other_charge', 'Others (₹)')}
                <div className="flex items-end"><button type="button" onClick={run} className="btn-gold !py-2.5 w-full">Calculate</button></div>
            </div>
            {err && <p className="text-xs text-maroon">{err}</p>}
            {quote && (quote.on_request ? (
                <p className="text-sm text-maroon">Can&rsquo;t price it yet: {quote.reason}.</p>
            ) : (
                <div className="text-sm">
                    <table className="w-full">
                        <tbody>
                            {quote.lines.map((l) => (
                                <tr key={l.key} className="border-t border-gold/15">
                                    <td className="py-1.5">{l.label}{l.note && <span className="text-charcoal/50 text-xs"> · {l.note}</span>}</td>
                                    <td className="py-1.5 text-right"><Money value={l.amount} /></td>
                                </tr>
                            ))}
                            <tr className="border-t border-gold/15"><td className="py-1.5">GST</td><td className="py-1.5 text-right"><Money value={quote.gst} /></td></tr>
                            <tr className="border-t border-gold/30 font-medium"><td className="py-1.5">Total</td><td className="py-1.5 text-right"><Money value={quote.total} /></td></tr>
                        </tbody>
                    </table>
                    <button type="button" onClick={() => onUse(quote.total)} className="btn-outline !py-2 !px-4 mt-3">Use {quote.total.toLocaleString('en-IN')} as the quote</button>
                </div>
            ))}
        </div>
    );
}

export function DesignRequests() {
    const [data, setData] = useState(null);
    const [kind, setKind] = useState('');
    const load = () => api.get('/admin/design-requests', { params: { kind: kind || undefined } }).then(({ data }) => setData(data));
    useEffect(() => { load(); /* eslint-disable-next-line */ }, [kind]);

    const save = async (id, patch) => { await api.patch(`/admin/design-requests/${id}`, patch); load(); };

    return (
        <div className="space-y-5">
            <div className="flex items-center justify-between flex-wrap gap-3">
                <h1 className="font-display text-2xl">Design &amp; makeover requests</h1>
                <select value={kind} onChange={(e) => setKind(e.target.value)} className={`${inputCls} max-w-[180px]`}>
                    <option value="">All</option><option value="custom">New designs</option><option value="makeover">Makeovers</option>
                </select>
            </div>
            {(data?.requests?.data ?? []).length === 0 && <Card><p className="text-sm text-charcoal/60">No requests yet.</p></Card>}
            {(data?.requests?.data ?? []).map((r) => (
                <Card key={r.id} title={`${r.kind === 'makeover' ? 'Makeover' : 'New design'} · ${r.name}`} action={<StatusBadge status={r.status} />}>
                    <div className="grid md:grid-cols-2 gap-5 text-sm">
                        <div className="space-y-1 text-charcoal/75">
                            <p>{r.email} · {r.phone}</p>
                            <p>{[r.jewellery_type, r.metal, r.purity && `${r.purity}kt`, r.approx_weight_g && `${r.approx_weight_g} g`, r.diamond_origin, r.diamond_size].filter(Boolean).join(' · ') || '—'}</p>
                            {r.budget && <p>Budget <Money value={r.budget} /></p>}
                            {r.details && <p className="whitespace-pre-line">{r.details}</p>}
                            <p className="text-xs text-charcoal/50">Received {fmt(r.created_at)}</p>
                            <div className="flex gap-2 pt-2">{(r.photos ?? []).map((p) => <a key={p} href={`/${p}`} target="_blank" rel="noreferrer"><img src={`/${p}`} alt="" className="w-16 h-16 object-cover border border-gold/30" /></a>)}</div>
                        </div>
                        <form className="grid grid-cols-2 gap-3 content-start" onSubmit={(e) => {
                            e.preventDefault();
                            const f = new FormData(e.target);
                            save(r.id, { status: f.get('status'), quote_amount: f.get('quote_amount') || null, quote_valid_until: f.get('quote_valid_until') || null, staff_notes: f.get('staff_notes') || null });
                        }}>
                            <Field label="Status">
                                <select name="status" defaultValue={r.status} className={inputCls}>
                                    {['new', 'costing', 'quoted', 'accepted', 'closed'].map((s) => <option key={s}>{s}</option>)}
                                </select>
                            </Field>
                            <Field label="Quote (₹)"><input name="quote_amount" type="number" min="0" defaultValue={r.quote_amount ?? ''} className={inputCls} /></Field>
                            <Field label="Quote valid until"><input name="quote_valid_until" type="date" defaultValue={r.quote_valid_until?.slice(0, 10) ?? ''} className={inputCls} /></Field>
                            <div className="flex items-end"><button className="btn-gold !py-2.5 w-full">Save</button></div>
                            <div className="col-span-2"><Field label="Staff notes"><textarea name="staff_notes" rows="2" defaultValue={r.staff_notes ?? ''} className={inputCls} /></Field></div>
                        </form>
                        <div className="md:col-span-2">
                            <CostingPanel request={r} onUse={(total) => save(r.id, { status: 'quoted', quote_amount: total, quote_valid_until: r.quote_valid_until?.slice(0, 10) ?? new Date(Date.now() + 7 * 864e5).toISOString().slice(0, 10), staff_notes: r.staff_notes })} />
                        </div>
                    </div>
                </Card>
            ))}
        </div>
    );
}

export function RateAlerts() {
    const [data, setData] = useState(null);
    useEffect(() => { api.get('/admin/rate-alerts').then(({ data }) => setData(data)); }, []);
    return (
        <div className="space-y-5">
            <h1 className="font-display text-2xl">Gold-rate alerts</h1>
            <Card>
                <p className="text-sm text-charcoal/70 mb-4">
                    {data?.active ?? 0} active. Email alerts go out as soon as a rate you publish meets them.
                    {data?.waiting_on_whatsapp ? ` ${data.waiting_on_whatsapp} WhatsApp alerts are waiting for a WhatsApp Business account.` : ''}
                </p>
                <div className="overflow-x-auto">
                    <table className="w-full text-sm min-w-[560px]">
                        <thead><tr className="text-left text-[10px] uppercase tracking-[0.16em] text-charcoal/60 border-b border-gold/20">
                            <th className="py-2 pr-3">Contact</th><th className="py-2 pr-3">Karat</th><th className="py-2 pr-3">Target</th><th className="py-2 pr-3">Weekly / offers</th><th className="py-2">Status</th>
                        </tr></thead>
                        <tbody>
                            {(data?.alerts?.data ?? []).map((a) => (
                                <tr key={a.id} className="border-b border-gold/10">
                                    <td className="py-2 pr-3">{a.name ? `${a.name} · ` : ''}{a.email ?? a.phone}</td>
                                    <td className="py-2 pr-3">{a.karat}K</td>
                                    <td className="py-2 pr-3"><Money value={a.target_rate} /></td>
                                    <td className="py-2 pr-3">{a.weekly_updates ? 'Weekly' : '—'} / {a.offers ? 'Offers' : '—'}</td>
                                    <td className="py-2">{a.active ? 'Waiting' : a.triggered_at ? `Sent ${fmt(a.triggered_at)}` : 'Stopped'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>
        </div>
    );
}

const BLANK_OFFER = { title: '', bank: '', description: '', terms: '', code: '', starts_on: '', ends_on: '', active: true };

export function Offers() {
    const [offers, setOffers] = useState([]);
    const [subscribers, setSubscribers] = useState(0);
    const [note, setNote] = useState('');
    const [form, setForm] = useState(BLANK_OFFER);
    const [editing, setEditing] = useState(null);
    const [error, setError] = useState('');
    const load = () => api.get('/admin/offers').then(({ data }) => { setOffers(data.offers); setSubscribers(data.subscribers ?? 0); });
    const announce = async (o) => {
        setNote('');
        try {
            const { data } = await api.post(`/admin/offers/${o.id}/announce`);
            setNote(`Emailed ${data.sent} subscriber${data.sent === 1 ? '' : 's'} about “${o.title}”.`);
            load();
        } catch (err) {
            setNote(err.response?.data?.message ?? 'Could not send.');
        }
    };
    useEffect(() => { load(); }, []);
    const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }));

    const save = async (e) => {
        e.preventDefault();
        setError('');
        try {
            editing ? await api.put(`/admin/offers/${editing}`, form) : await api.post('/admin/offers', form);
            setForm(BLANK_OFFER); setEditing(null); load();
        } catch (err) {
            const res = err.response?.data;
            setError(res?.errors ? Object.values(res.errors)[0][0] : 'Could not save.');
        }
    };
    const today = new Date().toISOString().slice(0, 10);

    return (
        <div className="space-y-5">
            <h1 className="font-display text-2xl">Offers</h1>
            <Card title={editing ? 'Edit offer' : 'New offer'}>
                <form onSubmit={save} className="grid md:grid-cols-2 gap-3">
                    <Field label="Title *"><input required value={form.title} onChange={set('title')} className={inputCls} /></Field>
                    <Field label="Bank"><input value={form.bank ?? ''} onChange={set('bank')} className={inputCls} /></Field>
                    <Field label="Starts *"><input required type="date" value={form.starts_on?.slice(0, 10) ?? ''} onChange={set('starts_on')} className={inputCls} /></Field>
                    <Field label="Ends *"><input required type="date" value={form.ends_on?.slice(0, 10) ?? ''} onChange={set('ends_on')} className={inputCls} /></Field>
                    <Field label="Code"><input value={form.code ?? ''} onChange={set('code')} className={inputCls} /></Field>
                    <label className="flex items-center gap-2 text-sm mt-6"><input type="checkbox" checked={!!form.active} onChange={set('active')} /> Show on site</label>
                    <div className="md:col-span-2"><Field label="Description"><textarea rows="2" value={form.description ?? ''} onChange={set('description')} className={inputCls} /></Field></div>
                    <div className="md:col-span-2"><Field label="Terms *"><textarea required rows="3" value={form.terms ?? ''} onChange={set('terms')} className={inputCls} /></Field></div>
                    {error && <p className="text-sm text-maroon md:col-span-2">{error}</p>}
                    <div className="flex gap-3"><button className="btn-gold !py-2.5 !px-6">Save</button>
                        {editing && <button type="button" className="text-sm" onClick={() => { setEditing(null); setForm(BLANK_OFFER); }}>Cancel</button>}</div>
                </form>
            </Card>
            <Card title="All offers">
                <p className="text-xs text-charcoal/60 mb-3">
                    {subscribers} customer{subscribers === 1 ? '' : 's'} asked to hear about offers. “Email subscribers” sends a live offer to them once.
                </p>
                {note && <p className="text-sm text-gold-ink mb-3">{note}</p>}
                {offers.length === 0 && <p className="text-sm text-charcoal/60">None yet.</p>}
                {offers.map((o) => {
                    const live = o.active && o.starts_on.slice(0, 10) <= today && o.ends_on.slice(0, 10) >= today;
                    return (
                        <div key={o.id} className="flex items-center justify-between gap-3 border-b border-gold/10 py-2.5 text-sm">
                            <span>{o.title}{o.bank ? ` · ${o.bank}` : ''} <span className="text-charcoal/50">({fmt(o.starts_on)} – {fmt(o.ends_on)})</span></span>
                            <span className="flex gap-3 shrink-0">
                                <span className={live ? 'text-gold-ink' : 'text-charcoal/50'}>{live ? 'Live' : 'Not showing'}</span>
                                {live && (o.announced_at
                                    ? <span className="text-charcoal/50">Emailed {fmt(o.announced_at)}</span>
                                    : <button className="text-gold-ink underline" onClick={() => announce(o)}>Email subscribers</button>)}
                                <button className="text-gold-ink" onClick={() => { setEditing(o.id); setForm({ ...o }); }}>Edit</button>
                                <button className="text-maroon" onClick={async () => { await api.delete(`/admin/offers/${o.id}`); load(); }}>Delete</button>
                            </span>
                        </div>
                    );
                })}
            </Card>
        </div>
    );
}

const BLANK_POST = { type: 'care', title: '', excerpt: '', body: '', event_date: '', event_place: '', published: false };

export function Posts() {
    const [data, setData] = useState(null);
    const [form, setForm] = useState(BLANK_POST);
    const [image, setImage] = useState(null);
    const [editing, setEditing] = useState(null);
    const [error, setError] = useState('');
    const load = () => api.get('/admin/posts').then(({ data }) => setData(data));
    useEffect(() => { load(); }, []);
    const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }));

    const save = async (e) => {
        e.preventDefault();
        setError('');
        const fd = new FormData();
        Object.entries(form).forEach(([k, v]) => {
            if (k === 'published') fd.append(k, v ? '1' : '0');
            else if (v !== null && v !== '' && ['type', 'title', 'excerpt', 'body', 'event_date', 'event_place'].includes(k)) fd.append(k, v);
        });
        if (image) fd.append('image', image);
        try {
            await api.post(editing ? `/admin/posts/${editing}` : '/admin/posts', fd);
            setForm(BLANK_POST); setImage(null); setEditing(null); load();
        } catch (err) {
            const res = err.response?.data;
            setError(res?.errors ? Object.values(res.errors)[0][0] : 'Could not save.');
        }
    };

    return (
        <div className="space-y-5">
            <h1 className="font-display text-2xl">Care, news &amp; events</h1>
            <Card title={editing ? 'Edit story' : 'New story'}>
                <form onSubmit={save} className="grid md:grid-cols-2 gap-3">
                    <Field label="Type">
                        <select value={form.type} onChange={set('type')} className={inputCls}>
                            {Object.entries(data?.types ?? {}).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                    </Field>
                    <Field label="Title *"><input required value={form.title} onChange={set('title')} className={inputCls} /></Field>
                    {form.type === 'event' && <>
                        <Field label="Event date"><input type="date" value={form.event_date?.slice(0, 10) ?? ''} onChange={set('event_date')} className={inputCls} /></Field>
                        <Field label="Place"><input value={form.event_place ?? ''} onChange={set('event_place')} className={inputCls} /></Field>
                    </>}
                    <div className="md:col-span-2"><Field label="Short summary"><input maxLength="300" value={form.excerpt ?? ''} onChange={set('excerpt')} className={inputCls} /></Field></div>
                    <div className="md:col-span-2"><Field label="Text (leave a blank line between paragraphs)"><textarea rows="8" value={form.body ?? ''} onChange={set('body')} className={inputCls} /></Field></div>
                    <Field label="Picture"><input type="file" accept="image/*" onChange={(e) => setImage(e.target.files[0])} className="text-sm" /></Field>
                    <label className="flex items-center gap-2 text-sm mt-6"><input type="checkbox" checked={!!form.published} onChange={set('published')} /> Published</label>
                    {error && <p className="text-sm text-maroon md:col-span-2">{error}</p>}
                    <div className="flex gap-3"><button className="btn-gold !py-2.5 !px-6">Save</button>
                        {editing && <button type="button" className="text-sm" onClick={() => { setEditing(null); setForm(BLANK_POST); }}>Cancel</button>}</div>
                </form>
            </Card>
            <Card title="All stories">
                {(data?.posts?.data ?? []).length === 0 && <p className="text-sm text-charcoal/60">None yet.</p>}
                {(data?.posts?.data ?? []).map((p) => (
                    <div key={p.id} className="flex items-center justify-between gap-3 border-b border-gold/10 py-2.5 text-sm">
                        <span>{data.types[p.type]} · {p.title}</span>
                        <span className="flex gap-3 shrink-0">
                            <span className={p.published_at ? 'text-gold-ink' : 'text-charcoal/50'}>{p.published_at ? 'Published' : 'Draft'}</span>
                            <button className="text-gold-ink" onClick={() => { setEditing(p.id); setForm({ ...p, published: !!p.published_at }); }}>Edit</button>
                            <button className="text-maroon" onClick={async () => { await api.delete(`/admin/posts/${p.id}`); load(); }}>Delete</button>
                        </span>
                    </div>
                ))}
            </Card>
        </div>
    );
}
