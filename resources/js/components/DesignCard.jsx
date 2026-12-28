import { Link } from 'react-router-dom';

// A made-to-order CAD design in a product listing. Same tile as ProductCard,
// but no cart: the design page turns it in 3D and asks us for a quote.
export default function DesignCard({ design }) {
    return (
        <div className="pc group relative h-full flex flex-col bg-white border border-gold/15 hover:border-gold/45 card-lift pc-tile" data-testid="design-card">
            <Link to={design.url} className="flex flex-col flex-1">
                <div className="img-zoom live-light relative aspect-square stage-bg">
                    <img src={`/${design.image_card ?? design.image}`} data-hd={design.image_hd ? '' : undefined} alt="" width="1200" height="1200" loading="lazy" decoding="async" className="w-full h-full object-cover" />
                    <span className="absolute top-2 left-2 sm:top-3 sm:left-3 bg-maroon text-white text-[9px] sm:text-[10px] uppercase tracking-[0.12em] sm:tracking-[0.2em] px-2 sm:px-3 py-1">
                        Made to order
                    </span>
                    {design.model && (
                        <span className="absolute bottom-2 right-2 sm:bottom-auto sm:top-3 sm:right-3 rounded-full border border-gold/60 bg-[#22090e]/85 px-2.5 py-1 text-[10px] uppercase tracking-[0.18em] text-gold-light">
                            3D
                        </span>
                    )}
                </div>
                <div className="px-3 pt-4 pb-3 text-center xl:px-4">
                    <p className="text-[9px] sm:text-[10px] uppercase tracking-[0.14em] sm:tracking-[0.18em] text-charcoal/65">
                        BIS-hallmarked gold
                    </p>
                    <h3 className="font-display uppercase text-[12px] sm:text-[13px] xl:text-[14px] tracking-[0.08em] sm:tracking-[0.12em] xl:tracking-[0.16em] leading-[1.3] mt-2 line-clamp-2 min-h-[2.6em] text-charcoal group-hover:text-gold-ink transition-colors duration-500">
                        {design.name}
                    </h3>
                    <p className="font-display italic text-[15px] xl:text-[17px] text-gold-ink mt-1">Price on request</p>
                </div>
            </Link>
            <div className="px-3 pb-3 xl:px-4 xl:pb-4">
                <Link
                    to={design.model ? `${design.url}?view=3d` : design.url}
                    className="pc-cta block text-center w-full uppercase font-medium text-[10px] xl:text-[11px] tracking-[0.1em] xl:tracking-[0.16em] py-3"
                >
                    {design.model ? 'View in 3D' : 'View design'}
                </Link>
            </div>
        </div>
    );
}
