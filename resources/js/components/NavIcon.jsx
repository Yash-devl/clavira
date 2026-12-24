// Small line icons for the category menu (Tanishq-style header). Drawn for
// Clavira, one per menu entry; stroke follows the text colour.
const ICONS = {
    '/shop': <><path d="M6 9l3-5h6l3 5-6 11z" /><path d="M6 9h12M10 9l2 11 2-11" /></>,
    '/category/rings': <><circle cx="12" cy="15" r="6" /><path d="M9.5 6.5L12 3.5l2.5 3L12 9.5z" /></>,
    '/category/earrings': <><path d="M8 3v3M16 3v3" /><circle cx="8" cy="8.5" r="2" /><circle cx="16" cy="8.5" r="2" /><path d="M8 10.5l-2 6h4zM16 10.5l-2 6h4z" /></>,
    '/category/bracelets': <><ellipse cx="12" cy="12" rx="9" ry="5" /><circle cx="6" cy="9.5" r="1" /><circle cx="12" cy="7" r="1" /><circle cx="18" cy="9.5" r="1" /></>,
    '/category/bangles': <><circle cx="12" cy="12" r="8.5" /><circle cx="12" cy="12" r="6" /></>,
    '/category/necklaces': <><path d="M4 3c0 8 3.5 12 8 12s8-4 8-12" /><path d="M12 15v1.5" /><path d="M12 16.5l-2 2.5 2 2.5 2-2.5z" /></>,
    '/category/pendants': <><path d="M6 3l6 8 6-8" /><path d="M12 11l-3 4 3 5.5 3-5.5z" /></>,
    '/category/pendant-sets': <><path d="M3 3l5 6 5-6" /><path d="M8 9l-2 3 2 3.5 2-3.5z" /><path d="M18 5v3" /><circle cx="18" cy="10" r="1.5" /><path d="M18 11.5l-1.5 4h3z" /></>,
    '/category/maang-tikka': <><path d="M12 2v8" /><circle cx="12" cy="14" r="4" /><circle cx="12" cy="14" r="1.5" /><path d="M12 18v2.5" /></>,
    '/category/nose-pins': <><circle cx="12" cy="12" r="3" /><path d="M12 4v3M12 17v3M4 12h3M17 12h3M6.5 6.5l2 2M15.5 15.5l2 2M17.5 6.5l-2 2M8.5 15.5l-2 2" /></>,
    '/category/mangalsutra': <><path d="M4 3c1 7 4 11 8 12 4-1 7-5 8-12" strokeDasharray="1.5 1.8" /><circle cx="10" cy="17.5" r="2" /><circle cx="14" cy="17.5" r="2" /></>,
    '/powermark': <><path d="M12 3l7 3v5c0 5-3 8.5-7 10-4-1.5-7-5-7-10V6z" /><path d="M12.5 7l-3 5.5h3l-1 4.5 3-5.5h-3z" /></>,
    '/occasions': <><path d="M4 10h16v10H4zM3 7h18v3H3zM12 7v13" /><path d="M12 7c-1.5-3-5-3.5-5-1.5S10 7 12 7zM12 7c1.5-3 5-3.5 5-1.5S14 7 12 7z" /></>,
    '/gold-exchange': <><circle cx="9" cy="9" r="5" /><path d="M15 4.5a5 5 0 010 9" /><path d="M4 17h13l-3-3M20 20H7l3 3" /></>,
    '/collections': <><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z" /><path d="M18.5 16l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z" /></>,
};

export default function NavIcon({ to, size = 18, className = '' }) {
    const icon = ICONS[to];
    if (!icon) return null;
    return (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.2"
            strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className={className}>
            {icon}
        </svg>
    );
}
