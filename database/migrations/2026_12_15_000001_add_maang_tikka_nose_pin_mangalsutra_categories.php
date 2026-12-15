<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Adds the Maang Tikka, Nose Pins and Mangalsutra categories (the Header
    // menu links to them), and files the mangalsutras that were listed under
    // Necklaces into the new Mangalsutra category. Additive only: no category
    // or product is deleted, and prices and everything else on the moved
    // products stay as they are. Safe to re-run: existing slugs are skipped.
    private const CATEGORIES = [
        ['Maang Tikka', 'maang-tikka', 'Heirloom adornments for the brow'],
        ['Nose Pins', 'nose-pins', 'Delicate studs & bridal naths'],
        ['Mangalsutra', 'mangalsutra', 'The sacred bond, reimagined'],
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

        $necklaces = DB::table('categories')->where('slug', 'necklaces')->value('id');
        $mangalsutra = DB::table('categories')->where('slug', 'mangalsutra')->value('id');

        if ($necklaces && $mangalsutra) {
            DB::table('products')
                ->where('category_id', $necklaces)
                ->where('name', 'like', '%mangalsutra%')
                ->update(['category_id' => $mangalsutra, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        $necklaces = DB::table('categories')->where('slug', 'necklaces')->value('id');
        $mangalsutra = DB::table('categories')->where('slug', 'mangalsutra')->value('id');

        if ($necklaces && $mangalsutra) {
            DB::table('products')
                ->where('category_id', $mangalsutra)
                ->where('name', 'like', '%mangalsutra%')
                ->update(['category_id' => $necklaces, 'updated_at' => now()]);
        }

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
