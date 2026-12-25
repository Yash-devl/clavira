import { useCallback, useEffect, useRef, useState } from 'react';

// "Load more" for long listings (categories hold hundreds of CAD designs).
// Page 1 comes with the page's own request; later pages are fetched here and
// appended, automatically as the shopper nears the end of the grid, or with
// the button. `fetchPage(n)` resolves to { products, designs } like the API.
export function useLoadMore(first, fetchPage) {
    const [extra, setExtra] = useState([]);
    const [loaded, setLoaded] = useState(1);
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);
    const token = useRef(0);

    // A new first page (new category, filter or sort) starts the list again.
    useEffect(() => {
        token.current += 1;
        setExtra([]);
        setLoaded(1);
        setBusy(false);
        setFailed(false);
    }, [first]);

    const products = first?.products;
    const designs = first?.designs;
    const last = Math.max(products?.last_page ?? 1, designs?.last_page ?? 1);
    const total = (products?.total ?? 0) + (designs?.total ?? 0);
    const per = 24;
    const shown = Math.min(loaded * per, products?.total ?? 0) + Math.min(loaded * per, designs?.total ?? 0);
    const items = [...(products?.data ?? []), ...(designs?.data ?? []), ...extra];
    const hasMore = Boolean(first) && loaded < last;

    const more = useCallback(() => {
        if (busy || !hasMore) return;
        const mine = token.current;
        const next = loaded + 1;
        setBusy(true);
        setFailed(false);
        fetchPage(next)
            .then((data) => {
                if (mine !== token.current) return;
                setExtra((prev) => [...prev, ...(data.products?.data ?? []), ...(data.designs?.data ?? [])]);
                setLoaded(next);
            })
            .catch(() => mine === token.current && setFailed(true))
            .finally(() => mine === token.current && setBusy(false));
    }, [busy, hasMore, loaded, fetchPage]);

    return { items, total, shown, hasMore, busy, failed, more };
}

export default function LoadMore({ state }) {
    const sentinel = useRef(null);
    const { hasMore, busy, failed, more, shown, total } = state;

    useEffect(() => {
        const el = sentinel.current;
        if (!el || !hasMore || busy || failed || !('IntersectionObserver' in window)) return undefined;
        const io = new IntersectionObserver((entries) => entries.some((e) => e.isIntersecting) && more(), { rootMargin: '600px 0px' });
        io.observe(el);
        return () => io.disconnect();
    }, [hasMore, busy, failed, more]);

    if (!total) return null;

    return (
        <div className="mt-12 flex flex-col items-center gap-5" data-testid="load-more">
            <span className="rounded-full border border-gold/40 bg-ivory/80 px-5 py-2 text-sm text-charcoal/75">
                Showing <strong className="text-charcoal">{shown}</strong> / {total}
            </span>
            {hasMore && <div ref={sentinel} aria-hidden="true" className="h-px w-full" />}
            {busy && (
                <p className="flex items-center gap-3 text-[11px] uppercase tracking-[0.18em] text-gold-ink" role="status">
                    <span className="h-4 w-4 rounded-full border-2 border-gold/30 border-t-gold animate-spin" aria-hidden="true" />
                    Loading more designs
                </p>
            )}
            {hasMore && !busy && (
                <button type="button" onClick={more} className="btn-outline">
                    {failed ? 'Try again' : 'Load more'}
                </button>
            )}
        </div>
    );
}
