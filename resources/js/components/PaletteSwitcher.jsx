import { useEffect, useState } from 'react';

/**
 * Design-preview pill (review tool — remove once a direction is chosen).
 * Two independent dimensions, both linkable and persisted:
 *   ?palette=champagne|emerald|bordeaux  — CSS variable color theme
 *   ?style=editorial|modern              — serif/sharp vs sans/rounded
 */
const PALETTES = [
    { key: '', label: 'Champagne Ivory', dot: '#b08d57', dark: '#1a1714' },
    { key: 'emerald', label: 'Emerald Regale', dot: '#ab8d52', dark: '#0f231c' },
    { key: 'bordeaux', label: 'Bordeaux Maison', dot: '#b98a5e', dark: '#2c1216' },
];

const STYLES = [
    { key: '', label: 'Editorial Serif' },
    { key: 'modern', label: 'Modern Rounded' },
];

function fromUrlOrStorage(param, storageKey, valid) {
    const fromUrl = new URLSearchParams(window.location.search).get(param);
    if (fromUrl !== null) {
        const key = ['champagne', 'editorial'].includes(fromUrl) ? '' : fromUrl;
        if (valid.some((v) => v.key === key)) return key;
    }
    return localStorage.getItem(storageKey) || '';
}

export default function PaletteSwitcher() {
    const [palette, setPalette] = useState(() => fromUrlOrStorage('palette', 'clv-palette', PALETTES));
    const [style, setStyle] = useState(() => fromUrlOrStorage('style', 'clv-style', STYLES));
    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (palette) document.documentElement.dataset.palette = palette;
        else delete document.documentElement.dataset.palette;
        localStorage.setItem('clv-palette', palette);
    }, [palette]);

    useEffect(() => {
        if (style) document.documentElement.dataset.style = style;
        else delete document.documentElement.dataset.style;
        localStorage.setItem('clv-style', style);
    }, [style]);

    const currentPalette = PALETTES.find((p) => p.key === palette) ?? PALETTES[0];
    const currentStyle = STYLES.find((s) => s.key === style) ?? STYLES[0];

    return (
        <div className="fixed bottom-5 left-5 z-[80] text-left" aria-label="Design preview">
            {open && (
                <div className="mb-2 bg-white/95 backdrop-blur border border-gold/30 shadow-xl p-2 w-56">
                    <p className="px-3 pt-1 pb-1.5 text-[9px] uppercase tracking-[0.2em] text-charcoal/40">Palette</p>
                    <div className="space-y-1">
                        {PALETTES.map((p) => (
                            <button
                                key={p.key}
                                onClick={() => setPalette(p.key)}
                                className={`flex items-center gap-3 w-full px-3 py-2 text-left text-[11px] uppercase tracking-[0.14em] transition-colors ${
                                    p.key === palette ? 'bg-gold/15 text-charcoal' : 'text-charcoal/70 hover:bg-gold/10'
                                }`}
                            >
                                <span className="flex -space-x-1">
                                    <span className="w-3.5 h-3.5 rounded-full border border-white" style={{ background: p.dark }} />
                                    <span className="w-3.5 h-3.5 rounded-full border border-white" style={{ background: p.dot }} />
                                </span>
                                {p.label}
                            </button>
                        ))}
                    </div>
                    <p className="px-3 pt-3 pb-1.5 text-[9px] uppercase tracking-[0.2em] text-charcoal/40 border-t border-gold/15 mt-2">Style</p>
                    <div className="space-y-1">
                        {STYLES.map((s) => (
                            <button
                                key={s.key}
                                onClick={() => setStyle(s.key)}
                                className={`block w-full px-3 py-2 text-left text-[11px] uppercase tracking-[0.14em] transition-colors ${
                                    s.key === style ? 'bg-gold/15 text-charcoal' : 'text-charcoal/70 hover:bg-gold/10'
                                }`}
                            >
                                {s.label}
                            </button>
                        ))}
                    </div>
                </div>
            )}
            <button
                onClick={() => setOpen((v) => !v)}
                className="flex items-center gap-2 bg-charcoal/90 backdrop-blur text-white/90 pl-3 pr-4 py-2.5 shadow-lg border border-gold/40 text-[10px] uppercase tracking-[0.18em] hover:border-gold transition-colors"
                aria-expanded={open}
            >
                <span className="flex -space-x-1">
                    <span className="w-3 h-3 rounded-full border border-charcoal" style={{ background: currentPalette.dark }} />
                    <span className="w-3 h-3 rounded-full border border-charcoal" style={{ background: currentPalette.dot }} />
                </span>
                {currentPalette.label} · {currentStyle.label}
            </button>
        </div>
    );
}
