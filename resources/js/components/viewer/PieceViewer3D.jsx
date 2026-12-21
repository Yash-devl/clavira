import { useEffect, useRef, useState } from 'react';

// Product-page 3D view: a real model turning on the maroon stage. three.js is
// pulled in only when this mounts (see PieceTurntable.js).
export default function PieceViewer3D({ piece, name }) {
    const wrap = useRef(null);
    const canvas = useRef(null);
    const [state, setState] = useState('loading');

    useEffect(() => {
        let stage = null;
        let ro = null;
        let io = null;
        let cancelled = false;
        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

        import('./PieceTurntable.js')
            .then(async ({ PieceTurntable }) => {
                if (cancelled) return;
                stage = new PieceTurntable(canvas.current, { reducedMotion: reduced });
                const fit = () => stage.resize(wrap.current.clientWidth, wrap.current.clientHeight);
                fit();
                ro = new ResizeObserver(fit);
                ro.observe(wrap.current);
                await stage.load(piece);
                if (cancelled) return;
                setState('ready');
                // Only spend frames while it is on screen.
                io = new IntersectionObserver(([entry]) => (entry.isIntersecting ? stage.start() : stage.stop()));
                io.observe(wrap.current);
            })
            .catch(() => !cancelled && setState('error'));

        return () => {
            cancelled = true;
            ro?.disconnect();
            io?.disconnect();
            stage?.dispose();
        };
    }, [piece]);

    return (
        <div ref={wrap} className="absolute inset-0 stage-bg" data-testid="piece-viewer-3d">
            <canvas
                ref={canvas}
                className="w-full h-full block cursor-grab active:cursor-grabbing touch-none"
                role="img"
                aria-label={`${name}, 3D view. Drag to turn.`}
            />
            {state === 'loading' && (
                <p className="absolute inset-0 flex items-center justify-center text-[11px] uppercase tracking-[0.2em] text-gold/80">
                    Loading 3D view…
                </p>
            )}
            {state === 'error' && (
                <p className="absolute inset-0 flex items-center justify-center text-sm text-ivory/80 px-6 text-center">
                    The 3D view could not load. The photos are still here.
                </p>
            )}
            {state === 'ready' && (
                <p className="absolute bottom-3 inset-x-0 text-center text-[10px] uppercase tracking-[0.22em] text-gold/70 pointer-events-none">
                    Drag to turn
                </p>
            )}
        </div>
    );
}
