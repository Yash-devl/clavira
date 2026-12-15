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
use Illuminate\Support\Facades\Cache;

class CatalogController extends Controller
{
    public function __construct(private readonly GoldRateService $goldRates) {}

    public function home(): JsonResponse
    {
        // The ticker reads from here; never let it serve yesterday's rate when
        // today's is fetchable (the scheduler cron may simply not be running).
        $this->goldRates->ensureFresh();

        return response()->json([
            'categories' => $this->homeCategories(),
            'collections' => Collection::edits()->where('active', true)->orderBy('sort_order')->get(),
            'featured' => Product::with('images')->where('featured', true)->where('active', true)->get()
                ->map(fn ($p) => $this->card($p)),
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
                ]),
            'gold_rate' => GoldRate::latest_rate(),
            'contact' => [
                'whatsapp' => config('clavira.whatsapp'),
                'phone' => config('clavira.phone'),
                'email' => config('clavira.email'),
                'instagram' => config('clavira.instagram'),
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

        return response()->json([
            'category' => $category,
            'hero_images' => $this->heroImages($category->hero_image, $pieces),
            'showcase' => [
                'video' => $this->showcaseVideo($category->slug),
                'images' => $this->showcaseImages($pieces),
            ],
            'products' => $query->paginate(24)->through(fn ($p) => $this->card($p)),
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

        return response()->json([
            'product' => $product,
            'related' => $related,
            // Lets the PDP price breakup value the gold at today's published
            // rate instead of a figure frozen at seed time.
            'gold_rate' => GoldRate::latest_rate(),
            'certificate' => $certificate?->only(['certificate_no', 'type']),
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
            return response()->json(['products' => []]);
        }

        $products = Product::with('images')
            ->where('active', true)
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"))
            ->limit(12)->get()
            ->map(fn ($p) => $this->card($p));

        return response()->json(['products' => $products]);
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
                $c->hero_image ??= Product::with('images')->where('category_id', $c->id)->where('active', true)
                    ->orderByDesc('featured')->orderBy('id')->first()?->primaryImage();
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
     * Photos for the category's turning 360° showcase: one per piece (its main
     * photo), at most ten, never a missing file, chosen so their backgrounds
     * look alike (the ring reads as one set rather than a patchwork of white,
     * navy, skin and black). Fewer than three is too few to turn, so it
     * returns none and the page keeps the photo header.
     */
    private function showcaseImages($products): array
    {
        $paths = $products
            ->map(fn (Product $p) => $p->primaryImage())
            ->filter(fn (?string $path) => $path && is_file(public_path($path)))
            ->unique()
            ->values();

        if ($paths->count() < 3) {
            return [];
        }

        $colours = $paths->mapWithKeys(fn (string $path) => [$path => $this->backgroundColour($path)])->filter();
        if ($colours->count() < 3) {
            return $paths->take(10)->all(); // photos we cannot read: keep the plain order
        }

        // The photo whose background has the most look-alikes anchors the set;
        // then the closest backgrounds to it, nearest first.
        $anchor = $colours->keys()->sortByDesc(fn (string $a) => $colours->filter(
            fn (array $c) => $this->colourDistance($colours[$a], $c) <= self::SHOWCASE_MATCH
        )->count())->first();

        $near = $colours
            ->map(fn (array $c) => $this->colourDistance($colours[$anchor], $c))
            ->sort();
        $alike = $near->filter(fn (float $d) => $d <= self::SHOWCASE_MATCH)->keys();
        // Too few look-alikes to make a ring: take the three closest anyway.
        $pick = $alike->count() >= 3 ? $alike : $near->keys()->take(3);

        return $pick->take(10)->values()->all();
    }

    /** How far apart (0-441 in RGB) two backgrounds may be and still look alike. */
    private const SHOWCASE_MATCH = 45;

    /**
     * A photo's background colour: the average of a thin frame around its
     * edge, where the piece itself rarely reaches. Cached per file version.
     */
    private function backgroundColour(string $path): ?array
    {
        $file = public_path($path);

        return Cache::rememberForever('showcase-bg:'.md5($path.'|'.@filemtime($file)), function () use ($file) {
            if (! function_exists('imagecreatefromstring')) {
                return null;
            }
            $img = @imagecreatefromstring((string) @file_get_contents($file));
            if (! $img) {
                return null;
            }
            $small = imagescale($img, 32, 32);
            imagedestroy($img);
            $sum = [0, 0, 0];
            $n = 0;
            for ($x = 0; $x < 32; $x++) {
                for ($y = 0; $y < 32; $y++) {
                    if ($x > 2 && $x < 29 && $y > 2 && $y < 29) {
                        continue; // inside the frame
                    }
                    $rgb = imagecolorat($small, $x, $y);
                    $sum[0] += ($rgb >> 16) & 0xFF;
                    $sum[1] += ($rgb >> 8) & 0xFF;
                    $sum[2] += $rgb & 0xFF;
                    $n++;
                }
            }
            imagedestroy($small);

            return array_map(fn ($v) => (int) round($v / $n), $sum);
        });
    }

    private function colourDistance(array $a, array $b): float
    {
        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }

    private function card(Product $p): array
    {
        $primary = $p->primaryImage();

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'price' => $p->base_price,
            'currency' => $p->currency,
            'image' => $primary,
            // A different shot for the card's hover crossfade (null when only one image)
            'image_alt' => $p->images->firstWhere('path', '!=', $primary)?->path,
            'diamond_type' => $p->diamond_type,
            'diamond_quality' => $p->diamond_quality,
            'is_jadau' => $p->is_jadau,
            'igi_certified' => $p->igi_certified,
            'category_slug' => $p->category?->slug,
        ];
    }
}
