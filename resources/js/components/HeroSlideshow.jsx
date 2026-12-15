import { useEffect, useState } from 'react';
import { AnimatePresence, motion, useReducedMotion } from 'framer-motion';

const INTERVAL = 6000;

/**
 * Rotating background for a section page's header (category, edit, occasion):
 * each photo fades in with a slow zoom, then cross-fades to the next.
 * Sits behind the header text, so the photos are decorative (empty alt).
 *
 * WCAG 2.2.2: anything that moves on its own for more than five seconds needs
 * a way to pause it, so there is a pause button. Visitors who have asked their
 * OS for reduced motion get the first photo, still.
 */
export default function HeroSlideshow({ images = [] }) {
    const reduceMotion = useReducedMotion();
    const [paused, setPaused] = useState(false);
    const key = images.join('|');
    const rotating = images.length > 1 && !reduceMotion;

    // The position is remembered per photo list, so a new section starts from
    // its own first photo on the very first frame.
    const [pos, setPos] = useState({ key, idx: 0 });
    const idx = pos.key === key ? pos.idx : 0;

    useEffect(() => {
        if (!rotating || paused) return;
        const t = setInterval(() => {
            if (document.visibilityState !== 'visible') return;
            setPos((p) => ({ key, idx: ((p.key === key ? p.idx : 0) + 1) % images.length }));
        }, INTERVAL);
        return () => clearInterval(t);
    }, [key, rotating, paused, images.length]);

    // Fetch the next photo early so the cross-fade never shows a half-loaded image.
    useEffect(() => {
        if (!rotating) return;
        const next = new Image();
        next.src = `/${images[(idx + 1) % images.length]}`;
    }, [idx, key, rotating]);

    if (!images.length) return null;
    const src = images[idx % images.length];

    return (
        <>
            <div className="absolute inset-0" aria-hidden="true">
                <AnimatePresence initial={true}>
                    <motion.img
                        key={`${key}#${src}`}
                        src={`/${src}`}
                        alt=""
                        className="absolute inset-0 w-full h-full object-cover"
                        initial={{ opacity: 0, scale: reduceMotion ? 1 : 1.03 }}
                        animate={{ opacity: 0.5, scale: reduceMotion ? 1 : 1.12 }}
                        exit={{ opacity: 0 }}
                        transition={{
                            opacity: { duration: 1.6, ease: 'easeInOut' },
                            scale: { duration: (INTERVAL + 1600) / 1000, ease: 'linear' },
                        }}
                    />
                </AnimatePresence>
                {/* Darkens the middle so the white title stays readable on any photo. */}
                <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(26,23,20,0.55)_0%,rgba(26,23,20,0.15)_70%)]" />
            </div>

            {rotating && (
                <button
                    type="button"
                    onClick={() => setPaused((p) => !p)}
                    aria-pressed={paused}
                    className="absolute bottom-3 right-3 md:bottom-4 md:right-5 z-10 p-2 text-white/60 hover:text-white transition-colors"
                >
                    <span className="sr-only">{paused ? 'Play the header photos' : 'Pause the header photos'}</span>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        {paused
                            ? <path d="M8 5v14l11-7z" />
                            : <><rect x="6" y="5" width="4" height="14" /><rect x="14" y="5" width="4" height="14" /></>}
                    </svg>
                </button>
            )}
        </>
    );
}
