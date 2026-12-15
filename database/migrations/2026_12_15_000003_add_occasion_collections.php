<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Shop by Occasion: six collections marked badge "Occasion"
    // (Collection::OCCASION_BADGE), which keeps them off The Edits listings.
    // Owners tick them per product in admin, like any collection. Slugs must
    // match resources/js/data/occasions.js. Insert-only and safe to re-run:
    // existing slugs are skipped, and no product is touched.
    private const OCCASIONS = [
        ['Wedding', 'wedding', 'For the bride, the groom and the big day'],
        ['Birthday', 'birthday', 'A gift to mark another year'],
        ['Just Because', 'just-because', 'No reason needed'],
        ['Anniversary', 'anniversary', 'For the years together'],
        ['Say Thanks', 'say-thanks', 'Gratitude, beautifully expressed'],
        ['Party', 'party', 'Pieces made to be noticed'],
    ];

    public function up(): void
    {
        $now = now();
        $sort = (int) DB::table('collections')->max('sort_order');

        foreach (self::OCCASIONS as [$name, $slug, $subtitle]) {
            if (DB::table('collections')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('collections')->insert([
                'name' => $name,
                'slug' => $slug,
                'badge' => 'Occasion',
                'subtitle' => $subtitle,
                'description' => null,
                'hero_image' => null,
                'sort_order' => ++$sort,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Deleting a collection only unlinks its products (the pivot
        // cascades); the products themselves are untouched. Still, keep any
        // occasion the owners have already filled.
        foreach (self::OCCASIONS as [, $slug]) {
            $id = DB::table('collections')->where('slug', $slug)->where('badge', 'Occasion')->value('id');
            if ($id && ! DB::table('collection_product')->where('collection_id', $id)->exists()) {
                DB::table('collections')->where('id', $id)->delete();
            }
        }
    }
};
