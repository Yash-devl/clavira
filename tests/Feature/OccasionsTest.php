<?php

namespace Tests\Feature;

use App\Models\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * Shop by Occasion (2026_12_15_000003), plus the homepage category tiles that
 * must not show blank boxes for categories that have no photography yet.
 */
class OccasionsTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    // Must match resources/js/data/occasions.js, which the menu links to.
    private const SLUGS = ['wedding', 'birthday', 'just-because', 'anniversary', 'say-thanks', 'party'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_15_000003_add_occasion_collections.php');
    }

    public function test_the_migration_adds_six_occasions_once(): void
    {
        Collection::whereIn('slug', self::SLUGS)->delete();

        $this->migration()->up();
        $this->migration()->up(); // re-running must not duplicate anything

        foreach (self::SLUGS as $slug) {
            $this->assertSame(1, Collection::where('slug', $slug)->where('badge', 'Occasion')->where('active', true)->count(), $slug);
        }
        $this->getJson('/api/collections/wedding')->assertOk()
            ->assertJsonPath('collection.name', 'Wedding')
            ->assertJsonPath('products', []);
    }

    public function test_the_menu_slugs_match_the_occasions_the_migration_creates(): void
    {
        preg_match_all("/slug: '([a-z-]+)'/", file_get_contents(resource_path('js/data/occasions.js')), $m);

        $this->assertSame(self::SLUGS, $m[1]);
    }

    public function test_occasions_stay_off_the_edits_listings_but_keep_their_products(): void
    {
        $edit = Collection::create(['name' => 'The Bridal Edit', 'slug' => 'bridal-edit', 'badge' => 'Special Collection', 'active' => true]);
        $plain = Collection::create(['name' => 'Untagged Edit', 'slug' => 'untagged-edit', 'active' => true]);
        $ring = $this->makeProduct(['name' => 'Anniversary Band']);
        Collection::where('slug', 'anniversary')->first()->products()->attach($ring->id);

        foreach (['/api/collections', '/api/home'] as $url) {
            $slugs = collect($this->getJson($url)->assertOk()->json('collections'))->pluck('slug');
            $this->assertTrue($slugs->contains($edit->slug), $url);
            $this->assertTrue($slugs->contains($plain->slug), "{$url}: a collection with no badge is still an Edit");
            $this->assertEmpty($slugs->intersect(self::SLUGS), "{$url} must not list occasions");
        }

        $this->getJson('/api/collections/anniversary')->assertOk()
            ->assertJsonPath('products.0.name', 'Anniversary Band');
    }

    public function test_rolling_back_keeps_an_occasion_the_owners_have_filled(): void
    {
        $ring = $this->makeProduct();
        Collection::where('slug', 'wedding')->first()->products()->attach($ring->id);

        $this->migration()->down();

        $this->assertTrue(Collection::where('slug', 'wedding')->exists());
        $this->assertFalse(Collection::where('slug', 'party')->exists());
        $this->assertNotNull($ring->fresh());
    }

    public function test_the_occasions_page_is_listed_and_has_its_own_title(): void
    {
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/occasions</loc>', $sitemap);
        $this->assertStringContainsString('/collections/just-because</loc>', $sitemap);

        $page = $this->get('/occasions')->assertOk()->getContent();
        $this->assertStringContainsString('Shop by Occasion', $page);
        $this->assertStringNotContainsString('noindex', $page);
    }

    public function test_homepage_tiles_borrow_a_product_photo_and_skip_categories_with_none(): void
    {
        $photographed = $this->makeCategory(['name' => 'Rings', 'slug' => 'rings-test', 'hero_image' => 'images/catalog/rings.jpg']);
        $borrowing = $this->makeCategory(['name' => 'Mangalsutra', 'slug' => 'mangalsutra-test']);
        $empty = $this->makeCategory(['name' => 'Nose Pins', 'slug' => 'nose-pins-test']);
        $product = $this->makeProduct([], $borrowing);
        $product->images()->create(['path' => 'images/catalog/mangalsutra-1.jpg', 'is_primary' => true]);
        // A tile shows only while there is something to buy (or a CAD design to order).
        $this->makeProduct(['slug' => 'ring-test-piece', 'sku' => 'RING-TEST'], $photographed);

        $tiles = collect($this->getJson('/api/home')->assertOk()->json('categories'))->keyBy('slug');

        $this->assertSame('images/catalog/rings.jpg', $tiles[$photographed->slug]['hero_image']);
        $this->assertSame('images/catalog/mangalsutra-1.jpg', $tiles[$borrowing->slug]['hero_image']);
        $this->assertFalse($tiles->has($empty->slug), 'a category with no photo and no products must not get a blank tile');
        $this->assertNull($borrowing->fresh()->hero_image, 'the borrowed photo is for display only, never saved');
    }
}
