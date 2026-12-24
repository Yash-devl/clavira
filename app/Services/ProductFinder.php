<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * One filter for every listing: search, All Jewellery, New Arrivals, Men's,
 * range pages, coloured diamonds (website plan tasks 13, 16 and 22).
 *
 * Filters, all optional, all from the query string:
 *   q         words matched against name, description, SKU, product code,
 *             category, range name, metal and stone words
 *   category  category slug          range     range slug (public ranges only)
 *   collection collection slug       metal     yellow|white|rose|gold|silver
 *   purity    14|18|22|24            stone     lab_grown|natural|polki|none|coloured
 *   gender    women|men|unisex|kids  occasion  free text
 *   min_price / max_price            budget (INR, on the listed price)
 *   new       only pieces added in the last N days (default window 60)
 *   sort      featured|newest|price_asc|price_desc
 */
class ProductFinder
{
    public const NEW_DAYS = 60;

    /** @var array<string, bool> */
    private static array $columns = [];

    /**
     * Whether products has a column yet. The range, code, gender and stone
     * columns come with the pricing-engine migration, which waits for a live
     * database backup; until it runs, filters on them are skipped instead of
     * failing.
     */
    public static function has(string $column): bool
    {
        return self::$columns[$column] ??= Schema::hasColumn('products', $column);
    }

    private const METAL_WORDS = ['yellow' => 'yellow', 'white' => 'white', 'rose' => 'rose', 'silver' => 'silver'];

    private const STONE_WORDS = [
        'lab' => 'lab_grown', 'lab-grown' => 'lab_grown', 'labgrown' => 'lab_grown',
        'natural' => 'natural', 'polki' => 'polki', 'kundan' => 'polki', 'plain' => 'none',
        'coloured' => 'coloured', 'colored' => 'coloured', 'fancy' => 'coloured',
    ];

    public function query(Request $request): Builder
    {
        $query = Product::with(['images', 'category'])->where('active', true);

        if ($q = trim((string) $request->query('q', ''))) {
            $this->applyWords($query, $q);
        }

        if ($slug = $request->query('category')) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $slug));
        }

        if ($slug = $request->query('collection')) {
            $query->whereHas('collections', fn ($c) => $c->where('slug', $slug));
        }

        if (($range = $request->query('range')) && $this->rangeIsPublic($range)) {
            $this->applyRange($query, $range);
        }

        if ($metal = $request->query('metal')) {
            $this->applyMetal($query, $metal);
        }

        if ($purity = (int) $request->query('purity')) {
            $query->where(fn ($w) => $w->where('default_purity', $purity)
                ->orWhereHas('variants', fn ($v) => $v->where('purity', $purity)));
        }

        if ($stone = $request->query('stone')) {
            $this->applyStone($query, $stone);
        }

        if (($gender = $request->query('gender')) && self::has('gender')) {
            // A piece without a gender is not assumed to be anyone's.
            $query->whereIn('gender', $gender === 'men' ? ['men', 'unisex'] : [$gender]);
        }

        if (($occasion = $request->query('occasion')) && self::has('occasion')) {
            $query->where('occasion', 'like', '%'.$occasion.'%');
        }

        if (is_numeric($min = $request->query('min_price'))) {
            $query->where('base_price', '>=', (float) $min);
        }
        if (is_numeric($max = $request->query('max_price'))) {
            $query->where('base_price', '<=', (float) $max);
        }

        if ($request->has('new')) {
            $days = max(1, (int) ($request->query('new') ?: self::NEW_DAYS));
            $query->where('created_at', '>=', now()->subDays($days));
        }

        return match ($request->query('sort', $request->has('new') ? 'newest' : 'featured')) {
            'price_asc' => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('featured')->orderBy('id'),
        };
    }

    public function rangeIsPublic(string $slug): bool
    {
        return \App\Support\Ranges::isPublic($slug);
    }

    /** Pieces in the range, or in its closest existing Edit until ranges are set. */
    public function applyRange(Builder $query, string $range): void
    {
        $collection = config("clavira.ranges.{$range}.collection");
        $match = config("clavira.ranges.{$range}.match", []);
        $byMatch = fn ($q) => $q->where(fn ($m) => collect($match)->each(fn ($v, $col) => $m->where($col, $v)));

        if (! self::has('range')) {
            if (! $collection && ! $match) {
                $query->whereRaw('1 = 0');

                return;
            }
            $query->where(fn ($w) => $w
                ->when($collection, fn ($o) => $o->orWhereHas('collections', fn ($c) => $c->where('slug', $collection)))
                ->when($match, fn ($o) => $o->orWhere($byMatch)));

            return;
        }

        $query->where(fn ($w) => $w->where('range', $range)
            ->when($collection, fn ($o) => $o->orWhereHas('collections', fn ($c) => $c->where('slug', $collection)))
            ->when($match, fn ($o) => $o->orWhere($byMatch)));
    }

    private function applyMetal(Builder $query, string $metal): void
    {
        if ($metal === 'silver') {
            self::has('metal_type') ? $query->where('metal_type', 'silver') : $query->whereRaw('1 = 0');

            return;
        }

        if (self::has('metal_type')) {
            $query->where(fn ($w) => $w->whereNull('metal_type')->orWhere('metal_type', 'gold'));
        }

        if (in_array($metal, ['yellow', 'white', 'rose'], true)) {
            $query->where(fn ($w) => $w->where('default_metal', $metal)
                ->orWhereHas('variants', fn ($v) => $v->where('metal', $metal)));
        }
    }

    private function applyStone(Builder $query, string $stone): void
    {
        if ($stone === 'coloured') {
            if (! self::has('diamond_fancy_colour')) {
                $query->whereRaw('1 = 0');

                return;
            }
            $query->whereNotNull('diamond_fancy_colour')->where('diamond_fancy_colour', '!=', '');

            return;
        }

        if (in_array($stone, ['lab_grown', 'natural', 'polki', 'none'], true)) {
            $query->where('diamond_type', $stone);
        }
    }

    /**
     * Each word must match somewhere: a word that names a metal, stone,
     * purity, range or category filters on it; anything else is matched as
     * text against name, description, SKU and product code.
     */
    private function applyWords(Builder $query, string $q): void
    {
        $ranges = collect(\App\Support\Ranges::all())
            ->filter(fn ($r) => $r['public'] ?? false)
            ->mapWithKeys(fn ($r, $slug) => [mb_strtolower($r['name']) => $slug]);
        $categories = Category::pluck('slug', 'name')->mapWithKeys(fn ($slug, $name) => [mb_strtolower($name) => $slug]);

        foreach (preg_split('/\s+/', mb_strtolower($q)) as $word) {
            $word = trim($word, " ,.;:'\"");
            if (mb_strlen($word) < 2) {
                continue;
            }

            if (isset(self::METAL_WORDS[$word])) {
                $this->applyMetal($query, self::METAL_WORDS[$word]);
            } elseif ($word === 'gold') {
                $this->applyMetal($query, 'gold');
            } elseif (isset(self::STONE_WORDS[$word])) {
                $this->applyStone($query, self::STONE_WORDS[$word]);
            } elseif (preg_match('/^(14|18|22|24)\s*(k|kt|ct|carat)$/', $word, $m)) {
                $query->where('default_purity', (int) $m[1]);
            } elseif (isset($ranges[$word])) {
                $this->applyRange($query, $ranges[$word]);
            } elseif ($slug = $this->categoryFor($word, $categories->all())) {
                $query->whereHas('category', fn ($c) => $c->where('slug', $slug));
            } elseif (in_array($word, ['diamond', 'diamonds'], true)) {
                $query->whereIn('diamond_type', ['lab_grown', 'natural']);
            } elseif (in_array($word, ['men', 'mens', "men's"], true) && self::has('gender')) {
                $query->whereIn('gender', ['men', 'unisex']);
            } else {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->when(self::has('product_code'), fn ($o) => $o->orWhere('product_code', 'like', $like))
                    ->orWhere('diamond_quality', 'like', $like));
            }
        }
    }

    /** "ring" and "rings" both find Rings; "pendant" finds Pendants (not Pendant Sets). */
    private function categoryFor(string $word, array $categories): ?string
    {
        foreach ([$word, $word.'s', rtrim($word, 's')] as $try) {
            if (isset($categories[$try])) {
                return $categories[$try];
            }
        }

        return null;
    }

    /** Ranges the storefront may name, with a count of their pieces. */
    public function publicRanges(): array
    {
        return collect(\App\Support\Ranges::all())
            ->filter(fn ($r) => $r['public'] ?? false)
            ->map(function ($r, $slug) {
                $q = Product::where('active', true);
                $this->applyRange($q, $slug);

                return ['slug' => $slug, 'name' => $r['name'], 'holds' => $r['holds'] ?? null, 'count' => $q->count()];
            })->values()->all();
    }

    public function collectionName(?string $slug): ?string
    {
        return $slug ? Collection::where('slug', $slug)->value('name') : null;
    }
}
