import { useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api';
import { Card } from './ui';

// Bulk product upload from the owners' sheet (website plan task 8).
// Save the sheet as CSV, check it, then import. New products arrive hidden so
// staff can approve each price and photo before they go live.
export default function ProductImport() {
    const [file, setFile] = useState(null);
    const [result, setResult] = useState(null);
    const [busy, setBusy] = useState(false);
    const [done, setDone] = useState(false);
    const [error, setError] = useState('');

    const send = async (step) => {
        if (!file) return;
        setBusy(true);
        setError('');
        const body = new FormData();
        body.append('file', file);
        try {
            const { data } = await api.post(`/admin/products/import/${step}`, body);
            setResult(data);
            setDone(step === 'commit');
        } catch (err) {
            setResult(err.response?.data?.rows ? err.response.data : null);
            setError(err.response?.data?.message ?? 'The file could not be read.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="space-y-5">
            <div className="flex items-center justify-between flex-wrap gap-3">
                <h1 className="font-display text-2xl">Bulk upload products</h1>
                <Link to="/admin/products" className="text-sm text-gold-ink hover:underline">← Products</Link>
            </div>

            <Card title="1. Fill the sheet">
                <p className="text-sm text-charcoal/70 leading-relaxed">
                    One row per product, matched on <strong>product code</strong> (e.g. RG-ENG-SOL-18Y-0001): a known code
                    updates that product, a new one creates it. Blank cells are left as they are. Leave a weight or rate
                    blank rather than guess; the site then shows &ldquo;Price on request&rdquo;. Save as CSV.
                </p>
                <a href="/api/admin/products/import/template" className="btn-outline inline-block mt-4 !py-2 !px-4 text-xs">Download the template</a>
            </Card>

            <Card title="2. Check, then import">
                <div className="flex flex-wrap items-center gap-3">
                    <input type="file" accept=".csv,text/csv" onChange={(e) => { setFile(e.target.files[0]); setResult(null); setDone(false); }} className="text-sm" />
                    <button className="btn-outline !py-2 !px-4 text-xs" disabled={!file || busy} onClick={() => send('preview')}>Check file</button>
                    <button className="btn-gold !py-2 !px-4 text-xs" disabled={!file || busy || !result || result.errors > 0 || done} onClick={() => send('commit')}>Import</button>
                </div>
                {error && <p className="text-sm text-maroon mt-3">{error}</p>}
                {result?.rows && (
                    <p className="text-sm mt-4">
                        {done ? 'Imported: ' : 'Ready: '}
                        {result.creates} new (hidden until approved) · {result.updates} updated · {result.errors} with errors
                    </p>
                )}
                {result?.rows?.length > 0 && (
                    <div className="overflow-x-auto mt-4">
                        <table className="w-full text-sm min-w-[560px]">
                            <thead>
                                <tr className="text-left text-[10px] uppercase tracking-[0.16em] text-charcoal/60 border-b border-gold/20">
                                    <th className="py-2 pr-3">Line</th><th className="py-2 pr-3">Code</th><th className="py-2 pr-3">Name</th><th className="py-2">Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                {result.rows.map((r) => (
                                    <tr key={r.line} className="border-b border-gold/10 align-top">
                                        <td className="py-2 pr-3">{r.line}</td>
                                        <td className="py-2 pr-3 font-mono text-xs">{r.product_code}</td>
                                        <td className="py-2 pr-3">{r.id ? <Link className="text-gold hover:underline" to={`/admin/products/${r.id}`}>{r.name}</Link> : r.name}</td>
                                        <td className={`py-2 ${r.errors.length ? 'text-maroon' : 'text-charcoal/70'}`}>
                                            {r.errors.length ? r.errors.join(' ') : (r.action ?? (r.exists ? 'will update' : 'will create'))}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Card>
        </div>
    );
}
