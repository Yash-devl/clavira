<?php

namespace App\Support;

/**
 * Made-to-order pieces from the supplier CAD library.
 *
 * resources/data/cad-catalog.json maps every design code with a picture in
 * public/images/cad to its category; config/cad_showcase.php lists the
 * hand-picked designs that lead each category (and its header ring).
 *
 * They are listed with the products and each has its own page at
 * /design/{CODE}, but they are not database products: no price, cart or stock.
 * A shopper asks for a quote ("Get this made") instead.
 */
class CadDesigns
{
    public const PER_PAGE = 24;

    private const SINGULAR = [
        'rings' => 'Ring',
        'earrings' => 'Earrings',
        'pendants' => 'Pendant',
        'bracelets' => 'Bracelet',
        'necklaces' => 'Necklace',
        'bangles' => 'Bangle',
    ];

    private static ?array $byCategory = null;

    /** Every listed design code, grouped by category slug: picks first, then the rest by code. */
    public static function codes(): array
    {
        if (static::$byCategory !== null) {
            return static::$byCategory;
        }

        $picks = config('cad_showcase.categories', []);
        $catalog = config('cad_showcase.catalog') ?? static::catalog();
        $picked = [];
        foreach ($picks as $slug => $codes) {
            foreach ($codes as $code) {
                $picked[$code] = $slug;
            }
        }

        $out = [];
        foreach ($picks as $slug => $codes) {
            $out[$slug] = array_values($codes);
        }
        foreach ($catalog as $code => $slug) {
            if (! isset($picked[$code])) {
                $out[$slug][] = $code;
            }
        }

        $out = array_map(fn (array $codes) => array_values(array_filter($codes,
            fn ($c) => preg_match('/^[A-Za-z0-9_-]{1,60}$/', $c) && is_file(public_path("images/cad-stage/{$c}.jpg")))), $out);

        return static::$byCategory = array_filter($out);
    }

    /** Test hook: forget the cached listing after changing config. */
    public static function flush(): void
    {
        static::$byCategory = null;
    }

    /** The category's designs as listing cards (all of them, or one page). */
    public static function forCategory(string $slug, ?int $limit = null): array
    {
        $codes = static::codes()[$slug] ?? [];
        if ($limit !== null) {
            $codes = array_slice($codes, 0, $limit);
        }

        return array_map(fn ($c) => static::card($c, $slug), $codes);
    }

    public static function count(string $slug): int
    {
        return count(static::codes()[$slug] ?? []);
    }

    /** One page of the category's designs, shaped like Laravel's paginator JSON. */
    public static function page(string $slug, int $page): array
    {
        return static::paginate(array_map(fn ($c) => [$c, $slug], static::codes()[$slug] ?? []), $page);
    }

    /** One page of every design, the categories taking turns so a page is mixed. */
    public static function pageAll(int $page): array
    {
        return static::paginate(static::interleaved(), $page);
    }

    /** A mixed handful for home-page rails: the picks, one category at a time. */
    public static function mixed(int $limit): array
    {
        return array_map(fn ($p) => static::card($p[0], $p[1]), array_slice(static::interleaved(), 0, $limit));
    }

    /**
     * Designs matching a search: by code, or every design of a category whose
     * name is in the query ("ring", "earrings").
     */
    public static function search(string $q, int $limit = 48): array
    {
        $needle = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $q));
        $words = array_map(fn ($w) => rtrim($w, 's'), preg_split('/[^a-z]+/', strtolower($q), -1, PREG_SPLIT_NO_EMPTY));
        $hits = [];
        foreach (static::codes() as $slug => $codes) {
            $wholeCategory = in_array(rtrim($slug, 's'), $words, true);
            foreach ($codes as $code) {
                if ($wholeCategory || ($needle !== '' && strlen($needle) >= 2 && str_contains(strtoupper($code), $needle))) {
                    $hits[] = static::card($code, $slug);
                    if (count($hits) >= $limit) {
                        return $hits;
                    }
                }
            }
        }

        return $hits;
    }

    /** One design by its code (case-insensitive), with the category it is listed in. */
    public static function find(string $code): ?array
    {
        foreach (static::codes() as $slug => $codes) {
            foreach ($codes as $c) {
                if (strcasecmp($c, $code) === 0) {
                    return static::card($c, $slug);
                }
            }
        }

        return null;
    }

    private static function interleaved(): array
    {
        $lists = static::codes();
        $out = [];
        for ($i = 0, $more = true; $more; $i++) {
            $more = false;
            foreach ($lists as $slug => $codes) {
                if (isset($codes[$i])) {
                    $out[] = [$codes[$i], $slug];
                    $more = true;
                }
            }
        }

        return $out;
    }

    public static function paginate(array $pairs, int $page): array
    {
        $total = count($pairs);
        $last = max(1, (int) ceil($total / static::PER_PAGE));
        $page = max(1, $page);
        $slice = array_slice($pairs, ($page - 1) * static::PER_PAGE, static::PER_PAGE);

        return [
            'data' => array_map(fn ($p) => static::card($p[0], $p[1]), $slice),
            'current_page' => $page,
            'last_page' => $last,
            'per_page' => static::PER_PAGE,
            'total' => $total,
        ];
    }

    private static function catalog(): array
    {
        $file = resource_path('data/cad-catalog.json');

        return is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    }

    private static function card(string $code, string $slug): array
    {
        $model = config("cad_showcase.models.{$code}");
        $hasModel = isset($model['model']) && is_file(public_path(ltrim($model['model'], '/')));

        return [
            // Shaped like a product card (ProductCard renders it as a DesignCard).
            'kind' => 'design',
            'id' => 'design-'.$code,
            'code' => $code,
            'name' => (static::SINGULAR[$slug] ?? 'Design').' Design '.$code,
            'category_slug' => $slug,
            'url' => '/design/'.$code,
            'image' => "images/cad-stage/{$code}.jpg",
            // The supplier's own render, shown as the second picture on the design page.
            'image_alt' => is_file(public_path("images/cad/{$code}.jpg")) ? "images/cad/{$code}.jpg" : null,
            // 1600 px versions made from the supplier's large originals (scripts/cad-stage.py),
            // for the design page and its close-up zoom; null until a design has them.
            'image_hd' => is_file(public_path("images/cad-hd/{$code}.webp")) ? "images/cad-hd/{$code}.webp" : null,
            'image_card' => is_file(public_path("images/cad-card/{$code}.webp")) ? "images/cad-card/{$code}.webp" : null,
            'image_zoom' => is_file(public_path("images/cad-zoom/{$code}.webp")) ? "images/cad-zoom/{$code}.webp" : null,
            'image_alt_hd' => is_file(public_path("images/cad-hd/{$code}-render.webp")) ? "images/cad-hd/{$code}-render.webp" : null,
            'model' => $hasModel ? $model + ['metal' => 'yellow'] : null,
            'price' => null,
            'on_request' => true,
        ];
    }
}
