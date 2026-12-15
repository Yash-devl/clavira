<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // The four Powermark categories (the Header's Powermark tab and the
    // /powermark page link to them; slugs must match resources/js/data/
    // powermark.js). Insert-only and safe to re-run: existing slugs are
    // skipped, and no product is touched.
    private const CATEGORIES = [
        ['Professional Brooches', 'professional-brooches', 'Understated emblems for the working wardrobe'],
        ['CA Brooches', 'ca-brooches', 'For Chartered Accountants'],
        ['Doctor Brooches', 'doctor-brooches', 'For the medical profession'],
        ['Lawyer Brooches', 'lawyer-brooches', 'For the bar and the bench'],
    ];

    public function up(): void
    {
        $now = now();
        $sort = (int) DB::table('categories')->max('sort_order');

        foreach (self::CATEGORIES as [$name, $slug, $tagline]) {
            if (DB::table('categories')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'tagline' => $tagline,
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
        // products.category_id cascades on delete, so a category that has
        // products is kept rather than taking them with it.
        foreach (self::CATEGORIES as [, $slug]) {
            $id = DB::table('categories')->where('slug', $slug)->value('id');
            if ($id && ! DB::table('products')->where('category_id', $id)->exists()) {
                DB::table('categories')->where('id', $id)->delete();
            }
        }
    }
};
