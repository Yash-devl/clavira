import { useEffect, useState } from 'react';
import api from '../api';
import { rateDateLabel } from '../format';
import { Card, Field, Money, StatusBadge, inputCls } from './ui';
import { fingerprint, toImage } from '../similar';

export default function Settings() {
    const [rates, setRates] = useState(null);
    const [r24, setR24] = useState('');
    const [form, setForm] = useState({ rate_22k: '', rate_18k: '', rate_14k: '' });
    const today = new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD, local
    const [rateDate, setRateDate] = useState(today);
    const [silver, setSilver] = useState('');
    const [msg, setMsg] = useState('');
    const [certs, setCerts] = useState(null);
    const [certForm, setCertForm] = useState({ certificate_no: '', type: 'IGI', item_name: '' });

    const loadRates = () => api.get('/admin/gold-rates').then(({ data }) => setRates(data));
    const loadCerts = (page = 1) => api.get('/admin/certificates', { params: { page } }).then(({ data }) => setCerts(data.certificates));

    useEffect(() => { loadRates(); loadCerts(); }, []);

    // Pre-fill purity rates from 24k using standard fineness. IBJA publishes its
    // own 22/18/14kt figures, which differ slightly, so overwrite these with IBJA's.
    const on24 = (v) => {
        setR24(v);
        const n = parseFloat(v);
        if (!isNaN(n)) {
            setForm({ rate_22k: (n * 0.916).toFixed(2), rate_18k: (n * 0.75).toFixed(2), rate_14k: (n * 0.585).toFixed(2) });
        }
    };

    const saveRate = async (e) => {
        e.preventDefault();
        setMsg('');
        await api.post('/admin/gold-rates', { rate_24k: r24, ...form, rate_date: rateDate, rate_silver: silver || null });
        setMsg('Gold rate published — the site shows it with its date straight away.');
        setR24('');
        loadRates();
    };

    const addCert = async (e) => {
        e.preventDefault();
        await api.post('/admin/certificates', certForm);
        setCertForm({ certificate_no: '', type: 'IGI', item_name: '' });
        loadCerts();
    };

    const delCert = async (id) => {
        if (!window.confirm('Remove this certificate?')) return;
        await api.delete(`/admin/certificates/${id}`);
        loadCerts();
    };

    return (
        <div className="space-y-6 max-w-4xl">
            <h1 className="font-display text-2xl">Settings</h1>

            <Card title="Gold rate (INR per gram)">
                {rates?.current && (
                    <p className="text-sm text-charcoal/60 mb-4">
                        Current: 24kt <strong className="text-gold"><Money value={rates.current.rate_24k} /></strong> · 22kt <Money value={rates.current.rate_22k} /> · 18kt <Money value={rates.current.rate_18k} /> · 14kt <Money value={rates.current.rate_14k} />{rates.current.rate_silver ? <> · silver <Money value={rates.current.rate_silver} /></> : null}
                        <span className="text-charcoal/60"> — rate for {rateDateLabel(rates.current, true)} ({rates.current.source})</span>
                    </p>
                )}
                <p className="text-xs text-charcoal/60 mb-4 leading-relaxed">
                    Enter the day&rsquo;s IBJA rate per gram here; customers see it with its date straight away. A rate entered
                    here is never overwritten by the daily feed on the same day. On weekends and holidays the last rate stays, with its date.
                </p>
                <form onSubmit={saveRate} className="grid grid-cols-2 md:grid-cols-7 gap-3 items-end">
                    <Field label="Rate date"><input required type="date" max={today} value={rateDate} onChange={(e) => setRateDate(e.target.value)} className={inputCls} /></Field>
                    <Field label="24kt (entry)"><input required type="number" step="0.01" value={r24} onChange={(e) => on24(e.target.value)} className={inputCls} /></Field>
                    <Field label="22kt"><input required type="number" step="0.01" value={form.rate_22k} onChange={(e) => setForm((f) => ({ ...f, rate_22k: e.target.value }))} className={inputCls} /></Field>
                    <Field label="18kt"><input required type="number" step="0.01" value={form.rate_18k} onChange={(e) => setForm((f) => ({ ...f, rate_18k: e.target.value }))} className={inputCls} /></Field>
                    <Field label="14kt"><input required type="number" step="0.01" value={form.rate_14k} onChange={(e) => setForm((f) => ({ ...f, rate_14k: e.target.value }))} className={inputCls} /></Field>
                    <Field label="Silver 999"><input type="number" step="0.01" value={silver} onChange={(e) => setSilver(e.target.value)} className={inputCls} /></Field>
                    <button type="submit" className="btn-gold !py-2.5">Publish</button>
                </form>
                {msg && <p className="text-sm text-gold-ink mt-3">{msg}</p>}
            </Card>

            <GoldFeedSettings onPublished={loadRates} />

            <Card title="Certificates (Verify Report)">
                <form onSubmit={addCert} className="grid grid-cols-2 md:grid-cols-4 gap-3 items-end mb-5">
                    <Field label="Certificate no."><input required value={certForm.certificate_no} onChange={(e) => setCertForm((f) => ({ ...f, certificate_no: e.target.value }))} className={inputCls} /></Field>
                    <Field label="Authority">
                        <select value={certForm.type} onChange={(e) => setCertForm((f) => ({ ...f, type: e.target.value }))} className={inputCls}>
                            <option>IGI</option><option>BIS</option>
                        </select>
                    </Field>
                    <Field label="Item name"><input required value={certForm.item_name} onChange={(e) => setCertForm((f) => ({ ...f, item_name: e.target.value }))} className={inputCls} /></Field>
                    <button type="submit" className="btn-outline !py-2.5">Add</button>
                </form>

                <div className="overflow-x-auto">
                    <table className="w-full text-sm min-w-[520px]">
                        <thead>
                            <tr className="text-left text-[10px] uppercase tracking-[0.16em] text-charcoal/60 border-b border-gold/20">
                                <th className="py-2 pr-3">Certificate</th>
                                <th className="py-2 pr-3">Type</th>
                                <th className="py-2 pr-3">Item</th>
                                <th className="py-2 pr-3">Product</th>
                                <th className="py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {(certs?.data ?? []).map((c) => (
                                <tr key={c.id} className="border-b border-gold/10">
                                    <td className="py-2 pr-3 font-medium">{c.certificate_no}</td>
                                    <td className="py-2 pr-3">{c.type}</td>
                                    <td className="py-2 pr-3 text-charcoal/70">{c.item_name}</td>
                                    <td className="py-2 pr-3 text-charcoal/60 text-xs">{c.product?.name ?? '—'}</td>
                                    <td className="py-2 text-right"><button onClick={() => delCert(c.id)} className="text-maroon/70 hover:text-maroon text-xs">Remove</button></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <SimilarIndex />

            <ContactDetails />

            <RangeVisibility />

            <DeliveryPincodes />
        </div>
    );
}

/** "Search with a photo": rebuild the design fingerprints after adding or changing products. */
function SimilarIndex() {
    const [info, setInfo] = useState(null);
    const [busy, setBusy] = useState('');
    const load = () => api.get('/admin/similar/products').then(({ data }) => setInfo(data));
    useEffect(() => { load(); }, []);

    const rebuild = async () => {
        const items = [];
        const list = info.products;
        for (let i = 0; i < list.length; i++) {
            setBusy(`Reading ${i + 1} of ${list.length}…`);
            try {
                items.push({ slug: list[i].slug, v: await fingerprint(await toImage('/' + list[i].photo)) });
            } catch { /* a missing photo just leaves that design out */ }
        }
        const cad = [];
        for (let i = 0; i < info.cad.length; i++) {
            setBusy(`Design library ${i + 1} of ${info.cad.length}…`);
            try {
                cad.push({ code: info.cad[i].code, v: await fingerprint(await toImage('/' + info.cad[i].photo)) });
            } catch { /* skip an unreadable picture */ }
        }
        setBusy('Saving…');
        try {
            const { data } = await api.post('/admin/similar/index', { model: 'mobilenet_v3_small', items, cad });
            setBusy(`Done: ${data.saved} of ${list.length} designs and ${data.cad_saved} library designs can now be found by photo.`);
            load();
        } catch {
            setBusy('Could not save. Please try again.');
        }
    };

    return (
        <Card title="Search with a photo">
            <p className="text-sm text-charcoal/70 mb-3">
                After adding products or changing their main photo, rebuild so shoppers can find them by photo. It runs in this browser and takes about a minute.
                {info?.built_at ? ` Last rebuilt ${new Date(info.built_at).toLocaleString('en-IN')}.` : ' Using the copy built at release.'}
            </p>
            <div className="flex flex-wrap items-center gap-4">
                <button type="button" disabled={!info || (busy && !busy.startsWith('Done') && !busy.startsWith('Could'))} onClick={rebuild} className="btn-gold !py-2.5 !px-6 disabled:opacity-50">
                    Rebuild ({info ? `${info.products.length} designs, ${info.cad.length} library` : '…'})
                </button>
                {busy && <span className="text-sm text-gold-ink">{busy}</span>}
            </div>
        </Card>
    );
}

/** BVC pincode list for "Check delivery" on product pages. */
function DeliveryPincodes() {
    const [info, setInfo] = useState(null);
    const [file, setFile] = useState(null);
    const [days, setDays] = useState(3);
    const [msg, setMsg] = useState('');
    const load = () => api.get('/admin/delivery').then(({ data }) => { setInfo(data); setDays(data.default_days); });
    useEffect(() => { load(); }, []);

    const upload = async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('file', file);
        fd.append('default_days', days);
        try {
            const { data } = await api.post('/admin/delivery', fd);
            setMsg(`Loaded ${data.count} pincodes. "Check delivery" is now on product pages.`);
            load();
        } catch (err) {
            setMsg(err.response?.data?.message ?? 'Could not read that file.');
        }
    };

    return (
        <Card title="Delivery pincodes (BVC)">
            <p className="text-sm text-charcoal/70 mb-3">
                Export the serviceable pincodes from your BVC Universe account as a CSV. Put the pincode in the first column and,
                optionally, the transit days in the second (1 for BVC&rsquo;s 24-hour areas, 2 for 48-hour). The product page adds
                dispatch time to these days: 3&ndash;5 days for ready pieces, 3&ndash;5 weeks for made-to-order. Until a list is
                uploaded, the check stays hidden.
            </p>
            <p className="text-sm mb-4">
                {info?.count ? `${info.count} pincodes loaded, updated ${new Date(info.updated_at).toLocaleString('en-IN')}.` : 'No list uploaded: the check is hidden.'}
            </p>
            <form onSubmit={upload} className="flex flex-wrap items-end gap-4">
                <Field label="CSV file"><input type="file" accept=".csv,text/csv" onChange={(e) => setFile(e.target.files[0])} className="text-sm" /></Field>
                <Field label="Days when blank"><input type="number" min="1" max="30" value={days} onChange={(e) => setDays(e.target.value)} className={inputCls + ' w-24'} /></Field>
                <button disabled={!file} className="btn-gold !py-2.5 !px-6 disabled:opacity-50">Upload</button>
                {info?.count > 0 && <button type="button" className="text-sm text-maroon" onClick={async () => { await api.delete('/admin/delivery'); setMsg('Check delivery switched off.'); load(); }}>Remove list</button>}
            </form>
            {msg && <p className="text-sm text-gold-ink mt-3">{msg}</p>}
        </Card>
    );
}

/** Phone, WhatsApp, email, social pages and store address shown in the footer. */
const CONTACT_FIELDS = [
    ['phone', 'Phone number', '+91 98xxx xxxxx'],
    ['whatsapp', 'WhatsApp number', '+91 98xxx xxxxx'],
    ['email', 'Customer care email', 'name@yourdomain'],
    ['instagram', 'Instagram page', 'https://www.instagram.com/…'],
    ['facebook', 'Facebook page', 'https://www.facebook.com/…'],
    ['youtube', 'YouTube channel', 'https://www.youtube.com/@…'],
    ['x', 'X (Twitter)', 'https://x.com/…'],
    ['linkedin', 'LinkedIn page', 'https://www.linkedin.com/company/…'],
    ['pinterest', 'Pinterest page', 'https://www.pinterest.com/…'],
    ['company_name', 'Registered company name', 'e.g. … Private Limited'],
    ['company_address', 'Registered office address', 'Street, city, state, pincode'],
    ['cin', 'CIN (company identification number)', 'U…'],
    ['grievance_officer', 'Grievance Officer (name, designation)', 'Name, Designation'],
    ['grievance_email', 'Grievance Officer email', 'name@yourdomain'],
    ['store_address', 'Store address', 'Shop no., street, city, pincode'],
];
function ContactDetails() {
    const [form, setForm] = useState({});
    const [msg, setMsg] = useState('');
    useEffect(() => { api.get('/admin/contact-details').then(({ data }) => setForm(data)); }, []);

    const save = async (e) => {
        e.preventDefault();
        setMsg('');
        try {
            const { data } = await api.put('/admin/contact-details', form);
            setForm(data);
            setMsg('Saved. The footer and contact links now use these details.');
        } catch (err) {
            const errors = err.response?.data?.errors;
            setMsg(errors ? Object.values(errors).flat().join(' ') : 'Could not save.');
        }
    };

    return (
        <Card title="Contact details & social pages">
            <p className="text-sm text-charcoal/70 mb-4">
                Shown in the footer and on the site. Anything left blank shows as &ldquo;Coming soon&rdquo;.
                Social links must start with https://.
            </p>
            <form onSubmit={save} className="grid sm:grid-cols-2 gap-4">
                {CONTACT_FIELDS.map(([key, label, ph]) => (
                    <Field key={key} label={label}>
                        <input value={form[key] ?? ''} placeholder={ph} onChange={(e) => setForm((f) => ({ ...f, [key]: e.target.value }))} className={inputCls} />
                    </Field>
                ))}
                <div className="sm:col-span-2 flex items-center gap-4">
                    <button className="btn-gold !py-2.5 !px-6">Save details</button>
                    {msg && <p className="text-sm text-gold-ink">{msg}</p>}
                </div>
            </form>
        </Card>
    );
}

/** Show or hide each brand range (home page "Our Exclusive Brands", range pages, search). */
function RangeVisibility() {
    const [ranges, setRanges] = useState([]);
    const [msg, setMsg] = useState('');
    useEffect(() => { api.get('/admin/ranges-visibility').then(({ data }) => setRanges(data)); }, []);

    const toggle = async (slug, value) => {
        const visible = Object.fromEntries(ranges.map((r) => [r.slug, r.slug === slug ? value : r.public]));
        const { data } = await api.put('/admin/ranges-visibility', { visible });
        setRanges(data);
        setMsg('Saved.');
    };

    return (
        <Card title="Brand ranges on the site">
            <p className="text-sm text-charcoal/70 mb-4">Untick a range to hide it everywhere on the site at once. Its pieces stay on sale.</p>
            <ul className="divide-y divide-gold/15">
                {ranges.map((r) => (
                    <li key={r.slug} className="flex items-center justify-between gap-4 py-2.5">
                        <span><strong className="font-medium">{r.name}</strong> <span className="text-sm text-charcoal/60">{r.holds}</span></span>
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={r.public} onChange={(e) => toggle(r.slug, e.target.checked)} /> Show
                        </label>
                    </li>
                ))}
            </ul>
            {msg && <p className="text-sm text-gold-ink mt-3">{msg}</p>}
        </Card>
    );
}

function GoldFeedSettings({ onPublished }) {
    const [feed, setFeed] = useState(null);
    const [form, setForm] = useState({ enabled: false, url: '', api_key: '' });
    const [msg, setMsg] = useState('');
    const [err, setErr] = useState('');
    const [busy, setBusy] = useState(false);

    const apply = (data) => { setFeed(data); setForm({ enabled: data.enabled, url: data.url || '', api_key: '' }); };
    useEffect(() => { api.get('/admin/gold-feed').then(({ data }) => apply(data)); }, []);

    const save = async (e, extra = {}) => {
        e?.preventDefault();
        setMsg(''); setErr('');
        try {
            const { data } = await api.put('/admin/gold-feed', { ...form, api_key: form.api_key || null, ...extra });
            apply(data);
            setMsg('Saved.');
        } catch (x) {
            setErr(Object.values(x.response?.data?.errors ?? {}).flat()[0] ?? 'Could not save.');
        }
    };

    const runNow = async () => {
        setMsg(''); setErr(''); setBusy(true);
        try {
            const { data } = await api.post('/admin/gold-feed/run');
            apply(data);
            if (data.published) onPublished?.();
        } catch (x) {
            setErr(x.response?.data?.message ?? 'Could not fetch.');
        } finally { setBusy(false); }
    };

    if (!feed) return null;
    const last = feed.last_attempt;
    const tone = { published: 'text-emerald-700', rejected: 'text-maroon', failed: 'text-maroon' }[last?.outcome] ?? 'text-charcoal/70';

    return (
        <Card title="Daily gold rate feed">
            <p className="text-sm text-charcoal/70 mb-4 leading-relaxed">
                When on, the site fetches the day&rsquo;s rate every day at {feed.run_at} (or on the first visit after that), and keeps
                the last good rate if the feed fails or is closed. A rate more than 20% a day away from the last one is refused and shown
                below. goldprice.org is blocked.
            </p>
            <p className="text-sm text-charcoal/70 mb-4 leading-relaxed">
                {feed.indicative
                    ? <>Source now: <strong>free indicative rate</strong> (xaus.com international price + {Math.round(feed.import_duty * 100)}% import duty), shown to customers as &ldquo;Indicative&rdquo;. Paste a licensed IBJA feed address to use that instead.</>
                    : <>Source now: <strong>the feed address below</strong>. Clear it to go back to the free indicative rate.</>}
            </p>
            <form onSubmit={save} className="grid gap-3 md:grid-cols-[auto_1fr_1fr_auto] items-end">
                <label className="flex items-center gap-2 text-sm pb-2.5">
                    <input type="checkbox" checked={form.enabled} onChange={(e) => setForm((f) => ({ ...f, enabled: e.target.checked }))} /> Update daily
                </label>
                <Field label="Feed address (https)"><input type="url" value={form.url} placeholder="https://api.metals.dev/v1/metal/authority?authority=ibja&currency=INR&unit=g" onChange={(e) => setForm((f) => ({ ...f, url: e.target.value }))} className={inputCls} /></Field>
                <Field label={feed.has_key ? 'API key (saved; type to replace)' : 'API key'}><input type="password" autoComplete="off" value={form.api_key} onChange={(e) => setForm((f) => ({ ...f, api_key: e.target.value }))} className={inputCls} /></Field>
                <button type="submit" className="btn-gold !py-2.5">Save</button>
            </form>
            <div className="flex flex-wrap items-center gap-3 mt-4 text-sm">
                <span>Status: <strong>{feed.active ? 'On' : 'Off'}</strong></span>
                <button type="button" onClick={runNow} disabled={!feed.active || busy} className="btn-outline !py-1.5 !px-3 disabled:opacity-40">{busy ? 'Fetching…' : 'Fetch now'}</button>
                {feed.has_key && <button type="button" onClick={(e) => save(e, { clear_key: true })} className="text-maroon/70 hover:text-maroon text-xs">Remove saved key</button>}
            </div>
            {last && (
                <p className={`text-sm mt-3 ${tone}`}>
                    Last attempt {new Date(last.at).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata', dateStyle: 'medium', timeStyle: 'short' })} IST: {last.detail}
                </p>
            )}
            {msg && <p className="text-sm text-gold-ink mt-3">{msg}</p>}
            {err && <p className="text-sm text-maroon mt-3">{err}</p>}
        </Card>
    );
}
