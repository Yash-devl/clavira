import { useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import Reveal from '../components/Reveal';
import GUIDE_DATA from '../data/guides';

// Setting guide rows: [style, what it suits]; malformed rows are skipped.
const SETTINGS = (GUIDE_DATA.settings ?? []).filter((r) => r.length === 2 && r[1]);
// Gemstone rows: [group, name, colour, mineral family].
const GEMS = (GUIDE_DATA.gemstones ?? []).filter((r) => r.length === 4 && r[1]);

// Plain-language definitions of terms used across the site.
const GLOSSARY = [
    ['BIS hallmark', 'The Bureau of Indian Standards mark on gold jewellery. It shows the purity (such as 22K916) and a six-digit HUID code unique to the piece.'],
    ['HUID', 'Hallmark Unique Identification: the six-character code in a BIS hallmark. You can check it in the BIS CARE app.'],
    ['Karat (K)', 'How much of the metal is pure gold, out of 24 parts. 22K is 91.6% gold, 18K is 75% and 14K is 58.5%.'],
    ['Carat (ct)', 'The weight of a diamond or gemstone. One carat is 0.2 grams; a "cent" is a hundredth of a carat.'],
    ['The 4Cs', 'Cut, colour, clarity and carat weight: the four measures a diamond is graded on.'],
    ['IGI report', 'A grading report from the International Gemological Institute recording a diamond’s 4Cs and whether it is natural or lab-grown.'],
    ['Lab-grown diamond', 'A real diamond, chemically and physically the same as a mined one, grown in a laboratory by the CVD or HPHT method.'],
    ['CVD and HPHT', 'The two ways diamonds are grown: Chemical Vapour Deposition, layer by layer from carbon gas, and High Pressure High Temperature, which recreates conditions deep in the earth.'],
    ['Natural diamond', 'A diamond formed in the earth over billions of years and mined.'],
    ['Polki', 'An uncut diamond kept in its natural shape, usually foil-backed, used in heritage Indian jewellery.'],
    ['Kundan', 'A setting where stones are held in place with thin strips of highly refined gold foil.'],
    ['Jadau', 'The craft of embedding stones into gold softened by heat, by hand, often combined with Kundan and enamel work.'],
    ['Meenakari', 'Coloured enamel work, often on the back of Jadau and Kundan pieces.'],
    ['Making charge', 'The cost of crafting a piece, shown separately from the gold and stones in our price break-up.'],
    ['Solitaire', 'A ring or pendant set with a single main diamond.'],
    ['Pavé', 'Many small stones set close together so the metal surface looks paved with diamonds.'],
    ['Melee', 'Very small diamonds, usually under a fifth of a carat, used as accents.'],
    ['Rhodium plating', 'A thin layer of rhodium that gives white gold its bright white finish. It can be renewed over time.'],
];

// "Know your jewellery" (CaratLane / PCJ guides, pld.live education pages in
// the "Website details" references). General, factual buying guidance only:
// no prices and no claims about particular pieces.

const SHAPES = [
    ['Round', 'M12 3a9 9 0 100 18 9 9 0 000-18z'],
    ['Oval', 'M12 2c4 0 7 4.5 7 10s-3 10-7 10-7-4.5-7-10 3-10 7-10z'],
    ['Pear', 'M12 2c3 4 7 8 7 13a7 7 0 01-14 0c0-5 4-9 7-13z'],
    ['Emerald', 'M8 2h8l3 3v14l-3 3H8l-3-3V5z'],
    ['Princess', 'M4 4h16v16H4z'],
    ['Cushion', 'M7 3h10a4 4 0 014 4v10a4 4 0 01-4 4H7a4 4 0 01-4-4V7a4 4 0 014-4z'],
    ['Marquise', 'M12 2c4 3 6 6.5 6 10s-2 7-6 10c-4-3-6-6.5-6-10s2-7 6-10z'],
    ['Heart', 'M12 21s-8-5-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 10c0 6-8 11-8 11z'],
    ['Radiant', 'M7 2h10l3 3v14l-3 3H7l-3-3V5z'],
    ['Baguette', 'M8 2h8v20H8z'],
];

const FOUR_CS = [
    ['Cut', 'How well the diamond is proportioned and polished. Cut decides how much light comes back to your eye, so it matters most for sparkle.'],
    ['Colour', 'Graded from D (colourless) down the alphabet. D to F look icy white; G to J look white once set, especially in yellow gold.'],
    ['Clarity', 'How few natural marks the stone has: FL and IF (flawless), VVS1–VVS2, VS1–VS2, SI1–SI2, then I1–I3. From VS onwards, marks are not visible without magnification.'],
    ['Carat', 'The weight of the diamond. One carat is 0.2 grams. The same carat weight can look larger or smaller depending on cut and shape.'],
];

const PURITY = [
    ['24K', '99.9%', '999', 'Pure gold. Too soft for most jewellery; used for coins and bars.'],
    ['22K', '91.6%', '916', 'The classic Indian jewellery gold: rich colour, used for bangles, chains and Kundan.'],
    ['18K', '75.0%', '750', 'Stronger, holds diamonds securely. Comes in yellow, white and rose.'],
    ['14K', '58.5%', '585', 'Hard-wearing and lighter on the pocket; good for everyday diamond pieces.'],
    ['9K', '37.5%', '375', 'Lowest BIS-recognised purity for gold jewellery.'],
];

const CARE = [
    'Put jewellery on last, after perfume, lotion and hairspray, and take it off first.',
    'Remove rings and bracelets for the gym, swimming, cleaning and cooking.',
    'Clean diamond and gold pieces in lukewarm water with a drop of mild soap and a soft brush, then dry with a lint-free cloth.',
    'Kundan, polki and meenakari should not be soaked: wipe with a soft dry cloth.',
    'Store each piece separately in its pouch or box so harder stones do not scratch softer metal.',
    'White gold is plated with rhodium for its bright finish; re-plating every year or two keeps it white.',
    'Have settings and clasps checked once a year. We do this at the atelier.',
];

function Section({ id, eyebrow, title, children }) {
    return (
        <section id={id} className="scroll-mt-32 py-14 border-t border-gold/20 first:border-t-0">
            <Reveal>
                <p className="eyebrow text-gold-ink mb-3">{eyebrow}</p>
                <h2 className="font-display text-3xl md:text-4xl text-charcoal">{title}</h2>
            </Reveal>
            <div className="mt-8">{children}</div>
        </section>
    );
}

export default function GuidePage() {
    const { hash } = useLocation();

    useEffect(() => {
        if (hash) {
            document.getElementById(hash.slice(1))?.scrollIntoView({ behavior: 'smooth' });
        } else {
            window.scrollTo(0, 0);
        }
    }, [hash]);

    return (
        <main>
            <section className="bg-charcoal text-white text-center py-20 px-4">
                <p className="eyebrow text-gold-light mb-4">Know Your Jewellery</p>
                <h1 className="font-display text-4xl md:text-5xl">Jewellery Guide</h1>
                <p className="text-white/60 mt-4 max-w-xl mx-auto">
                    Diamonds, gold purity, hallmarks, certificates and care: what to look for before you buy.
                </p>
                <nav className="mt-8 flex flex-wrap justify-center gap-2" aria-label="Guide sections">
                    {[['diamonds', 'Diamonds'], ['shapes', 'Shapes'], ['gold', 'Gold & Hallmark'], ['settings', 'Settings'], ['gemstones', 'Gemstones'], ['certificates', 'Certificates'], ['care', 'Care'], ['glossary', 'Glossary']].map(([id, l]) => (
                        <a key={id} href={`#${id}`} className="text-[11px] uppercase tracking-[0.18em] border border-white/25 hover:border-gold-light px-4 py-2">{l}</a>
                    ))}
                </nav>
            </section>

            <div className="max-w-5xl mx-auto px-4 lg:px-8">
                <Section id="diamonds" eyebrow="Diamond Guide" title="The 4Cs">
                    <div className="grid sm:grid-cols-2 gap-5">
                        {FOUR_CS.map(([t, body]) => (
                            <div key={t} className="bg-white/70 border border-gold/20 p-6">
                                <h3 className="font-display text-2xl text-maroon">{t}</h3>
                                <p className="text-sm text-charcoal/70 leading-relaxed mt-2">{body}</p>
                            </div>
                        ))}
                    </div>
                    <div className="grid md:grid-cols-2 gap-5 mt-8">
                        <div className="border border-gold/20 p-6">
                            <h3 className="font-display text-xl">Lab-grown diamonds</h3>
                            <p className="text-sm text-charcoal/70 leading-relaxed mt-2">
                                Real diamonds, grown in a laboratory by the CVD or HPHT process. They are the same
                                carbon crystal as a mined diamond, with the same hardness and sparkle, and are
                                graded on the same 4Cs.
                            </p>
                            <Link to="/shop?stone=lab_grown" className="inline-block text-[11px] uppercase tracking-[0.18em] text-gold-ink mt-4">Shop lab-grown →</Link>
                        </div>
                        <div className="border border-gold/20 p-6">
                            <h3 className="font-display text-xl">Natural diamonds</h3>
                            <p className="text-sm text-charcoal/70 leading-relaxed mt-2">
                                Formed in the earth over millions of years and mined. At Clavira, lab-grown and
                                natural pieces are listed separately, so one is never sold as the other.
                            </p>
                            <Link to="/shop?stone=natural" className="inline-block text-[11px] uppercase tracking-[0.18em] text-gold-ink mt-4">Shop natural →</Link>
                        </div>
                    </div>
                </Section>

                <Section id="shapes" eyebrow="Diamond Shapes" title="Find your shape">
                    <ul className="grid grid-cols-3 sm:grid-cols-5 gap-4">
                        {SHAPES.map(([name, d]) => (
                            <li key={name}>
                                <Link to={`/search?q=${name.toLowerCase()}`} className="group flex flex-col items-center gap-3 py-5 bg-white/60 border border-gold/20 hover:border-gold transition-colors">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1" className="text-maroon" aria-hidden="true">
                                        <path d={d} strokeLinejoin="round" />
                                    </svg>
                                    <span className="text-[11px] uppercase tracking-[0.16em] text-charcoal group-hover:text-gold-ink">{name}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Section>

                <Section id="gold" eyebrow="Gold Purity Guide" title="Karats, purity and the BIS hallmark">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm text-left border border-gold/20 bg-white/60">
                            <thead className="bg-maroon text-white">
                                <tr>
                                    {['Karat', 'Pure gold', 'Hallmark grade', 'Best for'].map((h) => (
                                        <th key={h} className="px-4 py-3 font-normal text-[11px] uppercase tracking-[0.14em]">{h}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {PURITY.map(([k, pct, grade, use]) => (
                                    <tr key={k} className="border-t border-gold/15">
                                        <td className="px-4 py-3 font-display text-lg text-maroon">{k}</td>
                                        <td className="px-4 py-3">{pct}</td>
                                        <td className="px-4 py-3">{grade}</td>
                                        <td className="px-4 py-3 text-charcoal/70">{use}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="grid md:grid-cols-2 gap-5 mt-8">
                        <div className="border border-gold/20 p-6">
                            <h3 className="font-display text-xl">Reading the BIS hallmark</h3>
                            <p className="text-sm text-charcoal/70 leading-relaxed mt-2">
                                Every hallmarked piece carries three marks: the BIS logo, the purity grade
                                (for example 22K916) and a six-character HUID code unique to that piece. You can
                                check the HUID in the government&rsquo;s BIS CARE app.
                            </p>
                        </div>
                        <div className="border border-gold/20 p-6">
                            <h3 className="font-display text-xl">Yellow, white and rose</h3>
                            <p className="text-sm text-charcoal/70 leading-relaxed mt-2">
                                The colour comes from what pure gold is mixed with. White gold uses white metals and
                                a rhodium finish; rose gold adds copper. The karat, not the colour, sets the purity.
                            </p>
                            <Link to="/gold-rate" className="inline-block text-[11px] uppercase tracking-[0.18em] text-gold-ink mt-4">Today&rsquo;s gold rate →</Link>
                        </div>
                    </div>
                </Section>

                <Section id="settings" eyebrow="Setting Guide" title="How stones are held">
                    <p className="text-charcoal/70 leading-relaxed max-w-3xl mb-6">
                        The setting is the metal work that holds a stone. It changes how much light reaches the stone, how secure it is and how the piece sits.
                    </p>
                    <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        {SETTINGS.map(([name, use]) => (
                            <div key={name} className="bg-white/70 border border-gold/20 p-5">
                                <h3 className="font-display text-xl text-maroon">{name}</h3>
                                <p className="text-sm text-charcoal/70 mt-1">{use}</p>
                            </div>
                        ))}
                    </div>
                </Section>

                <Section id="certificates" eyebrow="Certificates" title="What comes with your piece">
                    <p className="text-charcoal/70 leading-relaxed max-w-3xl">
                        Our diamond jewellery comes with an IGI report that records the stones&rsquo; grading, and
                        gold is BIS hallmarked. Each report has a number you can check yourself.
                    </p>
                    <Link to="/verify" className="btn-outline mt-6 inline-block">Verify a certificate</Link>
                </Section>

                <Section id="gemstones" eyebrow="Gemstones Guide" title="Coloured stones at a glance">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm min-w-[520px]">
                            <thead>
                                <tr className="text-left text-[11px] uppercase tracking-[0.16em] text-charcoal/60 border-b border-gold/30">
                                    <th className="py-2 pr-4 font-normal">Stone</th><th className="py-2 pr-4 font-normal">Colour</th><th className="py-2 pr-4 font-normal">Mineral</th><th className="py-2 font-normal">Group</th>
                                </tr>
                            </thead>
                            <tbody>
                                {GEMS.map(([group, name, colour, family]) => (
                                    <tr key={name} className="border-b border-gold/10">
                                        <td className="py-2 pr-4 text-charcoal">{name}</td><td className="py-2 pr-4 text-charcoal/70">{colour}</td><td className="py-2 pr-4 text-charcoal/70">{family}</td><td className="py-2 text-charcoal/60">{group}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Section>

                <Section id="care" eyebrow="Jewellery Care" title="Keeping it like new">
                    <ul className="grid md:grid-cols-2 gap-x-10 gap-y-4">
                        {CARE.map((t) => (
                            <li key={t} className="flex gap-3 text-sm text-charcoal/75 leading-relaxed">
                                <span className="text-gold mt-0.5" aria-hidden="true">✦</span>
                                {t}
                            </li>
                        ))}
                    </ul>
                    <Link to="/services/repair" className="btn-outline mt-8 inline-block">Repair &amp; restoration</Link>
                </Section>

                <Section id="glossary" eyebrow="Glossary" title="Jewellery terms, explained">
                    <dl className="grid md:grid-cols-2 gap-x-10 gap-y-6">
                        {GLOSSARY.map(([term, def]) => (
                            <div key={term}>
                                <dt className="font-display text-xl text-maroon">{term}</dt>
                                <dd className="text-sm text-charcoal/75 leading-relaxed mt-1">{def}</dd>
                            </div>
                        ))}
                    </dl>
                </Section>
            </div>
        </main>
    );
}
