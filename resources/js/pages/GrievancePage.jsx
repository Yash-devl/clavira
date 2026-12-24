import { Link } from 'react-router-dom';

/** Grievance redressal (Consumer Protection (E-Commerce) Rules, 2020). Officer details come from Admin > Settings. */
export default function GrievancePage() {
    const c = window.__CLAVIRA ?? {};
    const g = c.grievance ?? {};
    const co = c.company ?? {};
    const soon = <span className="italic text-charcoal/50">Coming soon</span>;
    const rows = [
        ['Grievance Officer', g.officer],
        ['Email', g.email && <a href={`mailto:${g.email}`} className="text-gold-ink underline">{g.email}</a>],
        ['Company', co.name],
        ['Registered address', co.address],
    ];

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Clavira</p>
                <h1 className="font-display text-4xl md:text-5xl">Grievance Redressal</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto">If something has gone wrong with an order, we want to put it right.</p>
            </section>
            <section className="max-w-3xl mx-auto px-4 lg:px-8 py-16 space-y-10">
                <div>
                    <h2 className="font-display text-2xl">Raise a complaint</h2>
                    <p className="text-charcoal/70 leading-relaxed mt-3">
                        Send us a message through our <Link to="/contact" className="text-gold-ink underline">Contact page</Link> with your
                        order number and what went wrong. If you are not satisfied with our reply, write to our Grievance Officer below.
                    </p>
                </div>
                <dl className="border border-gold/25 bg-ivory/70 divide-y divide-gold/15">
                    {rows.map(([k, v]) => (
                        <div key={k} className="grid sm:grid-cols-[12rem_1fr] gap-1 px-5 py-4">
                            <dt className="text-[11px] uppercase tracking-[0.16em] text-charcoal/60">{k}</dt>
                            <dd className="text-sm text-charcoal">{v || soon}</dd>
                        </div>
                    ))}
                </dl>
                <p className="text-sm text-charcoal/60">You may also approach the National Consumer Helpline (consumerhelpline.gov.in) or the consumer commission.</p>
            </section>
        </main>
    );
}
