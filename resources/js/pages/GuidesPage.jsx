import { useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import G from '../data/guides';

// Sizes the ring configurator offers (ProductPage / QuickViewModal RING_SIZES).
const OFFERED_RING_SIZES = [6, 8, 10, 12, 14, 16, 18];

const SECTIONS = [
    ['ring-size', 'Ring Size'],
    ['bangle-size', 'Bangle Size'],
    ['lengths', 'Chain & Lengths'],
    ['gold', 'Gold & Metals'],
    ['diamonds', 'Diamonds'],
    ['gemstones', 'Gemstones'],
    ['settings', 'Settings & Finishes'],
];

const GEM_GROUPS = ['Precious', 'Semi-precious', 'Navratna', 'Pearls', 'Organic', 'Simulant / Imitation'];

const fmt = (n) => (typeof n === 'number' ? n.toLocaleString('en-IN', { maximumFractionDigits: 3 }) : n);

export default function GuidesPage() {
    const { hash } = useLocation();

    useEffect(() => {
        const el = hash && document.getElementById(hash.slice(1));
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        else window.scrollTo(0, 0);
    }, [hash]);

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Know Your Jewellery</p>
                <h1 className="font-display text-4xl md:text-5xl">Size &amp; Jewellery Guide</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto leading-relaxed">
                    Ring and bangle sizes, chain lengths, gold purity, diamond grading and the language of
                    settings and finishes — everything you need to choose with confidence.
                </p>
            </section>

            <nav aria-label="Guide sections" className="border-b border-gold/20 bg-ivory">
                <ul className="max-w-6xl mx-auto px-4 lg:px-8 py-4 flex gap-2 overflow-x-auto">
                    {SECTIONS.map(([id, label]) => (
                        <li key={id} className="shrink-0">
                            <a
                                href={`#${id}`}
                                className="block px-4 py-2 min-h-[40px] border border-gold/30 text-[11px] uppercase tracking-[0.14em] hover:border-gold hover:text-gold-ink transition-colors"
                            >
                                {label}
                            </a>
                        </li>
                    ))}
                </ul>
            </nav>

            <div className="max-w-6xl mx-auto px-4 lg:px-8 py-14 space-y-20">
                {/* ---------- RING SIZE ---------- */}
                <Section id="ring-size" eyebrow="Rings" title="Ring Size Chart">
                    <div className="grid *:min-w-0 lg:grid-cols-[1fr_1.6fr] gap-10">
                        <div>
                            <Tips
                                items={[
                                    ['Measure an existing ring', 'Place a ring you already wear on a ruler and measure the inner diameter in mm, then find it in the chart.'],
                                    ['Wrap method', 'Wrap a strip of paper around the base of your finger, mark where it meets, and measure the length in mm — that is the circumference.'],
                                    ['Best time to measure', 'At the end of the day, when fingers are warm. Never when cold.'],
                                    ['Between sizes?', 'Choose the larger size, especially for wider bands.'],
                                ]}
                            />
                            <p className="mt-6 text-xs text-charcoal/60 leading-relaxed">
                                <span className="inline-block w-2 h-2 rounded-full bg-gold align-middle mr-2" aria-hidden="true" />
                                Sizes offered in our ring configurator. For any other size,{' '}
                                <Link to="/contact" className="text-gold-ink underline underline-offset-2">ask us</Link>.
                            </p>
                        </div>
                        <Table
                            caption="Indian ring sizes with inner circumference, inner diameter and approximate US and EU sizes"
                            head={['Indian', 'Circumference (mm)', 'Diameter (mm)', 'US (approx.)', 'EU / ISO']}
                            rows={G.ringSizes.map((r) => [
                                <span key="s" className="inline-flex items-center gap-2">
                                    {OFFERED_RING_SIZES.includes(r.in)
                                        ? <span className="w-2 h-2 rounded-full bg-gold" aria-label="offered" />
                                        : <span className="w-2 h-2" aria-hidden="true" />}
                                    {r.in}
                                </span>,
                                r.circ, r.dia.toFixed(1), r.us, r.eu,
                            ])}
                            tall
                        />
                    </div>
                    <Note>Conversions are standard approximations. For the closest fit, confirm with a physical ring sizer.</Note>
                </Section>

                {/* ---------- BANGLE SIZE ---------- */}
                <Section id="bangle-size" eyebrow="Bangles" title="Bangle Size Chart">
                    <p className="text-sm text-charcoal/70 leading-relaxed max-w-2xl mb-6">
                        Indian bangle sizes follow the 2-x system: the inner diameter is 2 inches plus x sixteenths
                        of an inch. Measure the inner diameter of a bangle that already fits you and match it below.
                    </p>
                    <Table
                        caption="Indian bangle sizes with inner diameter and circumference"
                        head={['Size', 'Inner diameter (in)', 'Inner diameter (mm)', 'Circumference (mm)', 'Typical fit']}
                        rows={G.bangleSizes.map((b) => [b.size, b.inch, b.mm.toFixed(1), b.circ.toFixed(1), b.fit])}
                    />
                    <Note>Bangle sizes are standard approximations; confirm against a bangle you own or a sizer.</Note>
                </Section>

                {/* ---------- LENGTHS ---------- */}
                <Section id="lengths" eyebrow="Chains, Bracelets & Earrings" title="Lengths & Sizes">
                    <div className="grid *:min-w-0 lg:grid-cols-2 gap-10">
                        <div>
                            <SubHead>Chain &amp; necklace length</SubHead>
                            <Table
                                caption="Chain and necklace lengths and where they fall"
                                head={['Length', 'Approx. cm', 'Where it falls']}
                                rows={G.chainLengths.map((c) => [c.len, c.cm, c.where])}
                            />
                        </div>
                        <div>
                            <SubHead>Bracelet, anklet &amp; mangalsutra</SubHead>
                            <Table caption="Typical bracelet, anklet and mangalsutra lengths" head={['Item', 'Typical length']} rows={G.otherLengths} />
                        </div>
                        <div>
                            <SubHead>Chain thickness</SubHead>
                            <Table caption="Chain thickness classes" head={['Class', 'Width', 'Typical use']} rows={G.chainThickness} />
                        </div>
                        <div>
                            <SubHead>Earring &amp; stud size</SubHead>
                            <Table caption="Earring and stud sizes by diameter" head={['Size', 'Diameter']} rows={G.studSizes} />
                        </div>
                    </div>
                </Section>

                {/* ---------- GOLD ---------- */}
                <Section id="gold" eyebrow="Metal" title="Gold Purity & Metals">
                    <p className="text-sm text-charcoal/70 leading-relaxed max-w-2xl mb-6">
                        Karat measures gold purity out of 24. Higher karat is purer and richer in colour; lower karat is
                        harder and better for everyday wear. Fine jewellery is made in 14K to 22K.
                    </p>
                    <Table
                        caption="Gold purity grades with fineness and BIS hallmark mark"
                        head={['Purity', 'Gold content', 'Fineness', 'BIS mark', 'Typical use']}
                        rows={G.goldPurity.map((g) => [
                            <span key="l" className={g.core ? 'font-medium' : 'text-charcoal/60'}>{g.label}</span>,
                            `${g.pct}%`, g.fine, g.mark, g.use,
                        ])}
                    />
                    <Note>
                        9K, 23K and 24K are shown for reference; 24K is used for coins and bars. A BIS hallmark is the BIS
                        logo, the purity mark and a 6-character HUID, and is mandatory for gold jewellery sold in notified
                        districts in India.
                    </Note>
                    <div className="grid *:min-w-0 lg:grid-cols-2 gap-10 mt-10">
                        <div>
                            <SubHead>Gold colours</SubHead>
                            <Table caption="Gold colours and how they are achieved" head={['Colour', 'How it is achieved', 'Common karats']} rows={G.goldColours} />
                        </div>
                        <div>
                            <SubHead>Other precious metals</SubHead>
                            <Table caption="Other precious metals and grades" head={['Metal', 'Grade', 'Purity', 'Typical use']} rows={G.otherMetals} />
                        </div>
                    </div>
                </Section>

                {/* ---------- DIAMONDS ---------- */}
                <Section id="diamonds" eyebrow="Diamonds" title="Diamond Guide">
                    <p className="text-sm text-charcoal/70 leading-relaxed max-w-2xl mb-8">
                        A diamond is graded on the 4Cs — cut, colour, clarity and carat — and its origin must always be
                        disclosed. A certificate from an independent lab records all of these.
                    </p>
                    <SubHead>Origin &amp; type</SubHead>
                    <Table caption="Diamond origins and types with disclosure notes" head={['Type', 'Description', 'Note']} rows={G.diamondOrigin.map((r) => r.slice(0, 3))} />

                    <div className="grid *:min-w-0 lg:grid-cols-2 gap-10 mt-10">
                        <div>
                            <SubHead>Colour (D–Z)</SubHead>
                            <Table caption="Diamond colour grades" head={['Grade', 'Range', 'Description']} rows={G.diamondColour.map((r) => r.slice(0, 3))} tall />
                        </div>
                        <div>
                            <SubHead>Clarity</SubHead>
                            <Table caption="Diamond clarity grades" head={['Grade', 'Name', 'Description']} rows={G.diamondClarity.map((r) => r.slice(0, 3))} tall />
                        </div>
                        <div>
                            <SubHead>Cut, polish &amp; symmetry</SubHead>
                            <Table caption="Cut, polish and symmetry grades" head={['Grade', 'Applies to']} rows={G.diamondCut.map((r) => r.slice(0, 2))} />
                        </div>
                        <div>
                            <SubHead>Fluorescence</SubHead>
                            <Table caption="Fluorescence grades" head={['Grade', 'Note']} rows={G.fluorescence.map((r) => [r[0], r[1] || '—'])} />
                        </div>
                        <div>
                            <SubHead>Carat weight bands</SubHead>
                            <Table caption="Carat weight bands" head={['Category', 'Carat range', 'Cents', 'Typical use']} rows={G.caratBands.map((r) => r.map((c) => c || '—'))} />
                        </div>
                        <div>
                            <SubHead>Round brilliant: size to carat</SubHead>
                            <Table
                                caption="Round brilliant diameter in mm and approximate carat weight"
                                head={['Diameter (mm)', 'Approx. carat', 'Approx. cents']}
                                rows={G.mmToCarat.map((r) => r.map(fmt))}
                                tall
                            />
                            <Note>For a well-proportioned round brilliant; actual weight depends on depth.</Note>
                        </div>
                        <div>
                            <SubHead>Shapes &amp; cuts</SubHead>
                            <Table caption="Diamond shapes and cut groups" head={['Shape', 'Group']} rows={G.diamondShapes.map((r) => r.slice(0, 2))} tall />
                        </div>
                        <div>
                            <SubHead>Certification labs</SubHead>
                            <Table caption="Diamond certification labs" head={['Lab', 'Full name']} rows={G.certLabs.map((r) => [r[0], r[1] || '—'])} />
                            <p className="mt-4 text-sm">
                                <Link to="/verify" className="text-gold-ink underline underline-offset-2">Verify a Clavira certificate →</Link>
                            </p>
                        </div>
                    </div>
                </Section>

                {/* ---------- GEMSTONES ---------- */}
                <Section id="gemstones" eyebrow="Colour" title="Gemstones & Pearls">
                    <div className="grid *:min-w-0 md:grid-cols-2 gap-10">
                        {GEM_GROUPS.map((group) => {
                            const rows = G.gemstones.filter((r) => r[0] === group);
                            const navratna = group === 'Navratna';
                            return (
                                <div key={group}>
                                    <SubHead>{group === 'Navratna' ? 'Navratna — the nine planetary gems' : group}</SubHead>
                                    <Table
                                        caption={`${group} stones`}
                                        head={navratna ? ['Stone – Planet'] : ['Stone', 'Colour', 'Family / material']}
                                        rows={rows.map((r) => (navratna ? [r[1]] : [r[1], r[2], r[3]]))}
                                    />
                                </div>
                            );
                        })}
                    </div>
                    <Note>Gemstone treatments such as heating, oiling, glass-filling and dyeing should always be disclosed.</Note>
                </Section>

                {/* ---------- SETTINGS & FINISHES ---------- */}
                <Section id="settings" eyebrow="Craft" title="Settings & Finishes">
                    <div className="grid *:min-w-0 lg:grid-cols-2 gap-10">
                        <div>
                            <SubHead>Stone settings</SubHead>
                            <Table caption="Stone setting styles" head={['Setting', 'Note']} rows={G.settings.map((r) => [r[0], r[1] || '—'])} />
                        </div>
                        <div>
                            <SubHead>Surface finishes</SubHead>
                            <Table caption="Metal surface finishes" head={['Finish', 'Note']} rows={G.finishes.map((r) => [r[0], r[1] || '—'])} />
                        </div>
                    </div>
                </Section>

                <section className="text-center border-t border-gold/20 pt-14">
                    <h2 className="font-display text-2xl md:text-3xl">Still unsure?</h2>
                    <p className="text-sm text-charcoal/70 mt-3 max-w-md mx-auto">
                        A Clavira advisor can help with sizing, metals and stones before you buy.
                    </p>
                    <div className="flex flex-col sm:flex-row gap-3 justify-center mt-6">
                        <Link to="/consultation" className="btn-gold">Book a Consultation</Link>
                        <Link to="/contact" className="btn-outline">Contact Us</Link>
                    </div>
                </section>
            </div>
        </main>
    );
}

function Section({ id, eyebrow, title, children }) {
    return (
        <section id={id} aria-labelledby={`${id}-title`} className="scroll-mt-24 lg:scroll-mt-40">
            <p className="eyebrow text-gold-ink mb-3">{eyebrow}</p>
            <h2 id={`${id}-title`} className="font-display text-3xl md:text-4xl mb-8">{title}</h2>
            {children}
        </section>
    );
}

function SubHead({ children }) {
    return <h3 className="text-[11px] uppercase tracking-[0.16em] text-charcoal/70 font-medium mb-3">{children}</h3>;
}

function Note({ children }) {
    return <p className="mt-4 text-xs text-charcoal/60 leading-relaxed max-w-3xl">{children}</p>;
}

function Tips({ items }) {
    return (
        <dl className="space-y-4">
            {items.map(([term, desc]) => (
                <div key={term} className="border-l-2 border-gold/40 pl-4">
                    <dt className="font-medium text-sm">{term}</dt>
                    <dd className="text-sm text-charcoal/70 mt-0.5 leading-relaxed">{desc}</dd>
                </div>
            ))}
        </dl>
    );
}

function Table({ caption, head, rows, tall = false }) {
    return (
        <div className={`overflow-auto border border-gold/20 ${tall ? 'max-h-[520px]' : ''}`} tabIndex={0} role="region" aria-label={caption}>
            <table className={`w-full text-sm border-collapse ${head.length >= 3 ? 'min-w-[540px]' : ''}`}>
                <caption className="sr-only">{caption}</caption>
                <thead className="sticky top-0 bg-ivory-dark">
                    <tr>
                        {head.map((h) => (
                            <th key={h} scope="col" className="text-left font-medium text-[11px] uppercase tracking-[0.1em] text-charcoal/80 px-3 py-2.5 whitespace-nowrap">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((r, i) => (
                        <tr key={i} className="border-t border-gold/10 even:bg-ivory-dark/40">
                            {r.map((c, j) => (
                                <td key={j} className={`px-3 py-2 align-top ${j === 0 ? 'font-medium min-w-[7rem]' : 'text-charcoal/80'}`}>{c}</td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
