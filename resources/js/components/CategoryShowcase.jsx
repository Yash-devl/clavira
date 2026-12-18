import { useEffect, useRef, useState } from 'react';
import { motion, useReducedMotion } from 'framer-motion';

/**
 * The moving header shown when a shopper opens a category.
 *
 * - If the category has a real video (public/images/videos/categories/{slug}.mp4),
 *   it plays muted on a loop behind the title.
 * - Otherwise its pieces' photos stand on a slowly turning 360° ring, like a
 *   jewellery turntable, and each piece also turns on its own axis.
 *
 * Both are decorative (the pieces are listed in the grid below), so they are
 * hidden from screen readers. WCAG 2.2.2: anything that moves on its own for
 * more than five seconds needs a pause, so there is a pause button. Visitors
 * who have asked their OS for reduced motion get a still ring, and the video
 * does not start on its own.
 */

const SPIN_SECONDS = 40;
const PIECE_SECONDS = 8;

function useCardWidth() {
    const pick = () => {
        const w = typeof window !== 'undefined' ? window.innerWidth : 1024;
        return w >= 1024 ? 190 : w >= 768 ? 160 : 104;
    };
    const [w, setW] = useState(pick);
    useEffect(() => {
        const onResize = () => setW(pick());
        window.addEventListener('resize', onResize);
        return () => window.removeEventListener('resize', onResize);
    }, []);
    return w;
}

function PauseButton({ paused, onToggle, what, place = 'bottom-3 right-3 md:bottom-4 md:right-5' }) {
    return (
        <button
            type="button"
            onClick={onToggle}
            aria-pressed={paused}
            className={`absolute ${place} z-10 p-2 text-white/60 hover:text-white transition-colors`}
        >
            <span className="sr-only">{paused ? `Play the ${what}` : `Pause the ${what}`}</span>
            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                {paused
                    ? <path d="M8 5v14l11-7z" />
                    : <><rect x="6" y="5" width="4" height="14" /><rect x="14" y="5" width="4" height="14" /></>}
            </svg>
        </button>
    );
}

export function ShowcaseVideo({ video }) {
    const reduceMotion = useReducedMotion();
    const ref = useRef(null);
    const [paused, setPaused] = useState(Boolean(reduceMotion));

    useEffect(() => {
        const v = ref.current;
        if (!v) return;
        if (paused) v.pause();
        else v.play().catch(() => setPaused(true)); // a browser that refuses autoplay shows the poster
    }, [paused, video.src]);

    return (
        <>
            <video
                ref={ref}
                key={video.src}
                src={`/${video.src}`}
                poster={video.poster ? `/${video.poster}` : undefined}
                muted
                loop
                playsInline
                preload="metadata"
                aria-hidden="true"
                className="absolute inset-0 w-full h-full object-cover opacity-60"
            />
            <div aria-hidden="true" className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(26,23,20,0.55)_0%,rgba(26,23,20,0.15)_70%)]" />
            <PauseButton paused={paused} onToggle={() => setPaused((p) => !p)} what="category video" />
        </>
    );
}

export function ShowcaseRing({ images }) {
    const reduceMotion = useReducedMotion();
    const [paused, setPaused] = useState(false);
    const cardW = useCardWidth();
    const cardH = Math.round(cardW * 1.3);
    const n = images.length;
    // Distance from the centre that lets n cards stand edge to edge with a small gap.
    const radius = Math.round((cardW / 2 + 10) / Math.tan(Math.PI / n));
    const spinning = !reduceMotion;

    return (
        <>
            <div
                aria-hidden="true"
                className="relative mx-auto flex items-center justify-center"
                style={{ height: cardH + 70, perspective: cardW * 7 }}
            >
                {/* Soft gold light under the turntable. */}
                <div className="absolute left-1/2 bottom-2 -translate-x-1/2 w-[70%] max-w-xl h-10 rounded-[50%] bg-gold/25 blur-2xl" />
                <motion.div
                    key={images.join('|')}
                    initial={{ opacity: 0, scale: 0.85 }}
                    animate={{ opacity: 1, scale: 1 }}
                    transition={{ duration: 1.2, ease: [0.22, 1, 0.36, 1] }}
                    style={{ transformStyle: 'preserve-3d', transform: 'rotateX(-6deg)' }}
                >
                    <div
                        className={`relative ${paused ? 'showcase-paused' : ''}`}
                        style={{
                            width: cardW,
                            height: cardH,
                            transformStyle: 'preserve-3d',
                            animation: spinning ? `showcase-spin ${SPIN_SECONDS}s linear infinite` : 'none',
                            animationPlayState: paused ? 'paused' : 'running',
                        }}
                    >
                        {images.map((src, i) => (
                            <div
                                key={src}
                                className="showcase-card absolute inset-0 border border-gold/40 showcase-card-bg shadow-[0_10px_30px_rgba(0,0,0,0.45)]"
                                style={{ transform: `rotateY(${(360 / n) * i}deg) translateZ(${radius}px)` }}
                            >
                                {/* Each piece also turns on its own axis while the ring goes round,
                                    started at a different point so they never turn in step. */}
                                <img
                                    src={`/${src}`}
                                    alt=""
                                    loading="eager"
                                    decoding="async"
                                    className={`w-full h-full object-cover ${spinning ? 'showcase-piece' : ''}`}
                                    style={spinning ? { animationDelay: `-${((PIECE_SECONDS / n) * i).toFixed(2)}s` } : undefined}
                                />
                            </div>
                        ))}
                    </div>
                </motion.div>
            </div>
            {spinning && <PauseButton paused={paused} onToggle={() => setPaused((p) => !p)} what="turning showcase" place="bottom-0 right-3 md:right-5" />}
        </>
    );
}
