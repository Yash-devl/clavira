<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Collection;
use App\Models\GoldRate;
use App\Models\Product;
use App\Services\GoldRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private ?GoldRate $rate = null;

    public function __construct(private readonly GoldRateService $goldRates) {}

    public function home(): JsonResponse
    {
        // The ticker reads from here; never let it serve yesterday's rate when
        // today's is fetchable (the scheduler cron may simply not be running).
        $this->goldRates->ensureFresh();

        return response()->json([
            'categories' => $this->homeCategories(),
            'collections' => Collection::edits()->where('active', true)->orderBy('sort_order')->get(),
            // Featured pieces, topped up with made-to-order CAD designs.
            'featured' => Product::with('images')->where('featured', true)->where('active', true)->get()
                ->map(fn ($p) => $this->card($p))
                ->pipe(fn ($c) => $c->concat(\App\Support\CadDesigns::mixed(max(0, 8 - $c->count())))),
            'testimonials' => \App\Models\Review::with('product:id,name,slug')
                ->where('status', 'approved')->where('rating', '>=', 4)
                ->latest('approved_at')->limit(8)->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'rating' => $r->rating,
                    'title' => $r->title,
                    'body' => \Illuminate\Support\Str::limit($r->body, 220),
                    'product_name' => $r->product?->name,
                    'product_slug' => $r->product?->slug,
                    'date' => ($r->approved_at ?? $r->created_at)?->toDateString(),
                ]),
            'gold_rate' => GoldRate::latest_rate(),
            // Front page (website plan task 21): the ranges, new arrivals, and
            // a video section that only appears once a video is supplied.
            'ranges' => collect(app(\App\Services\ProductFinder::class)->publicRanges())->reject(fn ($r) => $r['slug'] === 'clavira' && $r['count'] === 0)->values(),
            'new_arrivals' => Product::with(['images', 'category'])->where('active', true)
                ->orderByDesc('created_at')->orderByDesc('id')->limit(8)->get()
                ->map(fn ($p) => $this->card($p))
                ->pipe(fn ($c) => $c->concat(collect(\App\Support\CadDesigns::mixed(24))->slice(8)->take(max(0, 8 - $c->count()))))
                ->values(),
            'home_video' => is_file(public_path('images/videos/home.mp4')) ? [
                'src' => 'images/videos/home.mp4',
                'poster' => is_file(public_path('images/videos/home.jpg')) ? 'images/videos/home.jpg' : null,
            ] : null,
            'contact' => [
                'whatsapp' => \App\Support\Contact::whatsapp(),
                'phone' => \App\Support\Contact::phone(),
                'email' => \App\Support\Contact::email(),
                'instagram' => \App\Support\Contact::social()['Instagram'] ?? null,
            ],
        ]);
    }

    public function category(Request $request, string $slug): JsonResponse
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $query = Product::with('images')
            ->where('category_id', $category->id)
            ->where('active', true);

        if ($dt = $request->query('diamond_type')) {
            $query->where('diamond_type', $dt);
        }
        if ($request->query('jadau') === '1') {
            $query->where('is_jadau', true);
        }
        if ($metal = $request->query('metal')) {
            $query->whereHas('variants', fn ($q) => $q->where('metal', $metal));
        }
        if ($purity = $request->query('purity')) {
            $query->whereHas('variants', fn ($q) => $q->where('purity', (int) $purity));
        }
        if ($min = $request->query('min_price')) {
            $query->where('base_price', '>=', (float) $min);
        }
        if ($max = $request->query('max_price')) {
            $query->where('base_price', '<=', (float) $max);
        }

        $query = match ($request->query('sort', 'featured')) {
            'price_asc' => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderByDesc('featured')->orderBy('id'),
        };

        $pieces = Product::with('images')->where('category_id', $category->id)->where('active', true)->get();
        $hasDesigns = \App\Support\CadDesigns::count($category->slug) > 0;
        // Made-to-order CAD designs list after the products. They have no stone
        // type, Jadau work or price, so those filters leave them out.
        $designFilter = $request->query('diamond_type') || $request->query('jadau') === '1'
            || $request->query('min_price') || $request->query('max_price');

        return response()->json([
            'category' => $category,
            'hero_images' => $this->heroImages($category->hero_image, $pieces),
            'showcase' => [
                'video' => $this->showcaseVideo($category->slug),
                // Curated cards only while the category has something to buy or order.
                'images' => $ring = ($hasDesigns || $pieces->isNotEmpty() ? $this->curatedShowcase($category->slug) : [])
                    ?: $this->showcaseImages($pieces),
                // The same cards at up to 2000x2600, for larger screens; null where there is none.
                'images_big' => array_map($this->bigShowcaseCard(...), $ring),
            ],
            'designs' => $designFilter ? \App\Support\CadDesigns::paginate([], 1) : \App\Support\CadDesigns::page($category->slug, (int) $request->query('page', 1)),
            'products' => $query->paginate(24)->through(fn ($p) => $this->card($p)),
        ]);
    }

    /** A made-to-order CAD design's page: the design, and more from its category. */
    public function design(string $code): JsonResponse
    {
        $design = \App\Support\CadDesigns::find($code);
        abort_unless($design, 404);
        $category = Category::where('slug', $design['category_slug'])->first(['name', 'slug']);

        return response()->json([
            'design' => $design,
            'category' => $category,
            'more' => collect(\App\Support\CadDesigns::forCategory($design['category_slug'], 9))
                ->reject(fn (array $d) => $d['code'] === $design['code'])->take(8)->values(),
        ]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = Product::with(['images', 'variants', 'category', 'collections'])
            ->where('slug', $slug)->where('active', true)->firstOrFail();

        $related = Product::with('images')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('active', true)
            ->inRandomOrder()->limit(4)->get()
            ->map(fn ($p) => $this->card($p));

        $certificate = Certificate::where('product_id', $product->id)->first();

        $approved = \App\Models\Review::where('product_id', $product->id)->where('status', 'approved');

        // Lab-grown and natural are separate products (website plan task 12):
        // a lab-grown piece no longer offers a "natural" switch, and the
        // other way round. Older variant rows of the other kind stay in the
        // database but are not offered.
        if (in_array($product->diamond_type, ['lab_grown', 'natural'], true)) {
            $product->setRelation('variants', $product->variants
                ->filter(fn ($v) => $v->diamond_type === $product->diamond_type)->values());
        }

        // In-hand or neck view (website plan task 20) joins the gallery last.
        if ($product->in_hand_image) {
            $product->setRelation('images', $product->images->push(new \App\Models\ProductImage([
                'path' => $product->in_hand_image,
                'alt' => $product->name.' worn',
                'is_primary' => false,
                'sort_order' => 999,
            ])));
        }

        // A range name that is not cleared for use (trademark pending) never
        // reaches the storefront.
        if ($product->range && ! \App\Support\Ranges::isPublic($product->range)) {
            $product->setAttribute('range', null);
        }

        // The engine's price for every configuration, so the page shows the
        // same figure the cart will charge. Only sent when the engine is on.
        $pricing = app(\App\Services\PricingService::class);
        $rate = GoldRate::latest_rate();
        $quotes = $pricing->enabled()
            ? [
                'default' => $pricing->quote($product, null, 'IN', $rate),
                'variants' => $product->variants->mapWithKeys(fn ($v) => [$v->id => $pricing->quote($product, $v, 'IN', $rate)]),
            ]
            : null;

        return response()->json([
            'product' => $product,
            'related' => $related,
            // Lets the PDP price breakup value the gold at today's published
            // rate instead of a figure frozen at seed time.
            'gold_rate' => GoldRate::latest_rate(),
            'certificate' => $certificate?->only(['certificate_no', 'type']),
            'pricing' => $quotes,
            'rating' => [
                'count' => (clone $approved)->count(),
                'average' => round((clone $approved)->avg('rating') ?? 0, 1),
            ],
        ]);
    }

    public function collections(): JsonResponse
    {
        return response()->json([
            'collections' => Collection::edits()->where('active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function collection(string $slug): JsonResponse
    {
        $collection = Collection::where('slug', $slug)->firstOrFail();
        $products = $collection->products()->with('images')->where('active', true)->get();

        return response()->json([
            'collection' => $collection,
            'hero_images' => $this->heroImages($collection->hero_image, $products),
            'products' => $products->map(fn ($p) => $this->card($p)),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'designs' => []]);
        }

        // Code, range, metal, stone, purity and category words all filter
        // (website plan task 13), not just name and description.
        $products = app(\App\Services\ProductFinder::class)->query($request)
            ->limit(48)->get()
            ->map(fn ($p) => $this->card($p));

        return response()->json(['products' => $products, 'designs' => \App\Support\CadDesigns::search($q)]);
    }

    /**
     * Every listing page that isn't a category: All Jewellery, New Arrivals,
     * Men's, a range, coloured diamonds, a filtered search. Filters are
     * documented on ProductFinder.
     */
    public function shop(Request $request): JsonResponse
    {
        $finder = app(\App\Services\ProductFinder::class);
        $range = $request->query('range');

        if ($range && ! $finder->rangeIsPublic($range)) {
            abort(404);
        }

        return response()->json([
            'products' => $finder->query($request)->paginate(24)->through(fn ($p) => $this->card($p)),
            'designs' => $this->shopDesigns($request),
            'range' => $range ? [
                'slug' => $range,
                'name' => config("clavira.ranges.{$range}.name"),
                'holds' => config("clavira.ranges.{$range}.holds"),
            ] : null,
            'ranges' => $finder->publicRanges(),
            'new_days' => \App\Services\ProductFinder::NEW_DAYS,
        ]);
    }

    /**
     * Made-to-order CAD designs for a listing page: all of them (mixed), one
     * category's, or a search's matches. Pages built on a stone, range,
     * collection, gender or budget have none, since the designs carry no such data.
     */
    private function shopDesigns(Request $request): array
    {
        $page = (int) $request->query('page', 1);
        foreach (['stone', 'range', 'collection', 'gender', 'min_price', 'max_price'] as $key) {
            if ($request->filled($key)) {
                return \App\Support\CadDesigns::paginate([], 1);
            }
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $hits = mb_strlen($q) >= 2 ? \App\Support\CadDesigns::search($q, 2000) : [];

            return \App\Support\CadDesigns::paginate(array_map(fn ($d) => [$d['code'], $d['category_slug']], $hits), $page);
        }
        if ($category = $request->query('category')) {
            return \App\Support\CadDesigns::page((string) $category, $page);
        }

        return \App\Support\CadDesigns::pageAll($page);
    }

    public function goldRate(): JsonResponse
    {
        $this->goldRates->ensureFresh();

        return response()->json(['gold_rate' => GoldRate::latest_rate()]);
    }

    /**
     * Public rate history for the /gold-rate page. Always returns the full
     * 30-day window; the page slices it client-side for its 7/14/21/30 toggle
     * so switching ranges costs no round-trip.
     */
    public function goldRateHistory(): JsonResponse
    {
        $this->goldRates->ensureFresh();

        $current = GoldRate::latest_rate();
        $previous = GoldRate::previousDay();

        $change = null;
        if ($current && $previous) {
            $change = [
                'rate_24k' => round($current->rate_24k - $previous->rate_24k, 2),
                'rate_22k' => round($current->rate_22k - $previous->rate_22k, 2),
                'rate_18k' => round($current->rate_18k - $previous->rate_18k, 2),
                'rate_14k' => round($current->rate_14k - $previous->rate_14k, 2),
                'since' => ($previous->rate_date ?? $previous->effective_at)->toDateString(),
            ];
        }

        return response()->json([
            'gold_rate' => $current,
            'change' => $change,
            'series' => GoldRate::series(30),
        ]);
    }

    /**
     * Homepage category tiles. A category without its own photo borrows its
     * first product's, and one with neither is left off rather than shown
     * as a blank tile (new categories arrive before their photography).
     */
    private function homeCategories()
    {
        return Category::where('active', true)->orderBy('sort_order')->get()
            ->each(function (Category $c) {
                $first = Product::with('images')->where('category_id', $c->id)->where('active', true)
                    ->orderByDesc('featured')->orderBy('id')->first();
                if (\App\Support\CadDesigns::count($c->slug) > 0) {
                    // Leads with its first made-to-order design on the stage.
                    $c->hero_image = $this->curatedShowcase($c->slug)[0] ?? \App\Support\CadDesigns::forCategory($c->slug, 1)[0]['image'];
                } elseif (! $first) {
                    // Nothing to buy or order: no tile, whatever photo it has.
                    $c->hero_image = null;
                } else {
                    $c->hero_image ??= $first->primaryImage();
                }
            })
            ->filter(fn (Category $c) => $c->hero_image)
            ->values();
    }

    /**
     * Photos for a section page's rotating header: the section's own photo
     * plus its pieces' photos, largest first (the header is full-width, so
     * pixel width decides how sharp it looks), at most six. A section with no
     * photos gets none and keeps its plain dark header.
     */
    private function heroImages(?string $hero, $products): array
    {
        return collect([$hero])
            ->merge($products->flatMap(fn (Product $p) => $p->images->sortBy('sort_order')->pluck('path')))
            ->filter()
            ->unique()
            ->map(fn (string $path) => ['path' => $path, 'width' => @getimagesize(public_path($path))[0] ?? 0])
            ->filter(fn (array $i) => $i['width'] > 0) // a missing file would show as a blank slide
            ->sortByDesc('width')
            ->take(6)
            ->pluck('path')
            ->values()
            ->all();
    }

    /**
     * A real video for the category's header, when one has been uploaded as
     * public/images/videos/categories/{slug}.mp4 (public/images is served
     * straight from the web root, so no route is needed). Optional poster:
     * the same name with .jpg.
     */
    private function showcaseVideo(string $slug): ?array
    {
        $base = "images/videos/categories/{$slug}";
        if (! is_file(public_path("{$base}.mp4"))) {
            return null;
        }

        return [
            'src' => "{$base}.mp4",
            'poster' => is_file(public_path("{$base}.jpg")) ? "{$base}.jpg" : null,
        ];
    }

    /**
     * The hand-picked photos for a category's ring, when there are any:
     * public/images/showcase/categories/{slug}/*.jpg, in file-name order, at
     * most ten. These are the sharpest studio shots of the category, picked
     * by eye, so they win over the per-piece cards below. Fewer than three:
     * none, and the per-piece cards are used.
     */
    private function curatedShowcase(string $slug): array
    {
        $files = glob(public_path("images/showcase/categories/{$slug}/*.jpg")) ?: [];
        sort($files);
        $paths = array_map(fn (string $f) => "images/showcase/categories/{$slug}/".basename($f), array_slice($files, 0, 10));

        return count($paths) >= 3 ? $paths : [];
    }

    /** The large version of a ring card (scripts/showcase-cards.py), when it has one. */
    private function bigShowcaseCard(string $path): ?string
    {
        $big = preg_replace(['#/categories/#', '#\.jpg$#'], ['/categories-big/', '.webp'], $path);

        return $big !== $path && str_contains($big, '/categories-big/') && is_file(public_path($big)) ? $big : null;
    }

    /**
     * Photos for the category's turning 360° showcase: one per piece, at most
     * ten. Each is the piece cut out onto the dark stage card, made by
     * scripts/piece-stage.py as public/images/showcase/<photo name>.jpg, so
     * every photo on the ring has the same background. A piece whose card has
     * not been made is left off. A single piece is too few to turn, so it
     * returns none and the page keeps the plain navy header.
     */
    private function showcaseImages($products): array
    {
        $paths = $products
            ->map(fn (Product $p) => $p->primaryImage())
            ->filter()
            ->map(fn (string $path) => 'images/showcase/'.pathinfo($path, PATHINFO_FILENAME).'.jpg')
            ->filter(fn (string $card) => is_file(public_path($card)))
            ->unique()
            ->take(10)
            ->values()
            ->all();

        return count($paths) >= 2 ? $paths : [];
    }

    private function card(Product $p): array
    {
        $primary = $p->primaryImage();

        // With the pricing engine on, cards show the same price the product
        // page and cart will (or "Price on request").
        $pricing = app(\App\Services\PricingService::class);
        $quote = $pricing->enabled() ? $pricing->quote($p, null, 'IN', $this->rate ??= GoldRate::latest_rate()) : null;

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'price' => $quote ? $quote['subtotal'] : $p->base_price,
            'on_request' => $quote ? $quote['on_request'] : false,
            // Hover video and in-hand view (website plan task 20).
            'hover_video' => $p->hover_video,
            'in_hand_image' => $p->in_hand_image,
            'currency' => $p->currency,
            'image' => $p->displayImage(),
            // false: no clean cut-out, so the card mounts the original photo on the stage
            'image_on_stage' => $p->displayImageIsOnStage(),
            // A different shot for the card's hover crossfade (null when only one image)
            'image_alt' => $p->images->firstWhere('path', '!=', $primary)?->path,
            'diamond_type' => $p->diamond_type,
            'diamond_quality' => $p->diamond_quality,
            // "18KT · EF-VVS" line under the name (CaratLane-style card).
            'purity' => $p->default_purity,
            'is_jadau' => $p->is_jadau,
            'igi_certified' => $p->igi_certified,
            'category_slug' => $p->category?->slug,
        ];
    }
}
