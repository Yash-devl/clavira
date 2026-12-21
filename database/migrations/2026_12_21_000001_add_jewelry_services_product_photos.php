<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts Vikash's own studio renders (from his "Jewelry Services" folder) on
 * the 23 products they match by design and metal. Each photo becomes the
 * product's primary image and the old photos move one place down in the
 * gallery; nothing is deleted. Where there is a front/side/back sheet of the
 * same piece, it goes in second. Seeders never run on live, so this is how
 * the change reaches clavira.in. Re-runnable: rows already added are skipped.
 */
return new class extends Migration
{
    private const BATCH = 'jewelry-services-2026-12-21';

    /** product slug => true when a "-views" sheet exists for it */
    private const PRODUCTS = [
        'crossover-bangle-bracelet' => true,
        'marquise-vine-bangle' => true,
        'rose-pave-bangle-bracelet' => true,
        'floral-station-bracelet' => false,
        'wave-cuff' => false,
        'rose-trio-stack' => false,
        'twist-pave-bangle-pair' => true,
        'filigree-diamond-bangle-pair' => true,
        'marquise-eternity-bangle' => false,
        'amethyst-royale-kada' => false,
        'rose-pave-bangle' => false,
        'rose-swirl-statement-ring' => false,
        'emerald-cut-cocktail-ring' => false,
        'radiant-halo-ring' => false,
        'toi-et-moi-twin-stone-ring' => false,
        'marquise-floral-cluster-ring' => false,
        'emerald-halo-pendant' => true,
        'leaf-pave-pendant' => false,
        'velvet-rouge-set' => true,
        'cascade-drop-set' => false,
        'layered-y-drop-necklace' => false,
        'mesh-collar-necklace' => false,
        'chandelier-fringe-necklace' => false,
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::PRODUCTS as $slug => $hasViews) {
            $product = DB::table('products')->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            $images = DB::table('product_images')->where('product_id', $product->id);
            if ((clone $images)->where('ingest_batch', self::BATCH)->exists()) {
                continue;
            }

            $added = $hasViews ? 2 : 1;
            (clone $images)->update(['is_primary' => false, 'sort_order' => DB::raw("sort_order + {$added}")]);

            $rows = [[
                'product_id' => $product->id,
                'path' => "images/catalog/js-{$slug}.jpg",
                'alt' => $product->name,
                'is_primary' => true,
                'sort_order' => 0,
                'ingest_batch' => self::BATCH,
                'created_at' => $now,
                'updated_at' => $now,
            ]];
            if ($hasViews) {
                $rows[] = array_merge($rows[0], [
                    'path' => "images/catalog/js-{$slug}-views.jpg",
                    'alt' => "{$product->name}: front, side and back views",
                    'is_primary' => false,
                    'sort_order' => 1,
                ]);
            }
            DB::table('product_images')->insert($rows);
        }
    }

    public function down(): void
    {
        foreach (self::PRODUCTS as $slug => $hasViews) {
            $product = DB::table('products')->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }
            $images = DB::table('product_images')->where('product_id', $product->id);
            $removed = (clone $images)->where('ingest_batch', self::BATCH)->delete();
            if (! $removed) {
                continue;
            }
            (clone $images)->update(['sort_order' => DB::raw("CASE WHEN sort_order >= {$removed} THEN sort_order - {$removed} ELSE 0 END")]);
            $first = (clone $images)->orderBy('sort_order')->orderBy('id')->first();
            if ($first) {
                DB::table('product_images')->where('id', $first->id)->update(['is_primary' => true]);
            }
        }
    }
};
