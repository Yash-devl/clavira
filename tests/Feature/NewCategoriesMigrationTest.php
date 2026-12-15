<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * The 2026_12_15 migration runs against the live catalogue, so it is replayed
 * here on a database shaped like live: the three categories missing and the
 * mangalsutras still filed under Necklaces.
 */
class NewCategoriesMigrationTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private const SLUGS = ['maang-tikka', 'nose-pins', 'mangalsutra'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_15_000001_add_maang_tikka_nose_pin_mangalsutra_categories.php');
    }

    public function test_it_adds_the_categories_and_moves_only_the_mangalsutras(): void
    {
        Category::whereIn('slug', self::SLUGS)->delete();
        $necklaces = $this->makeCategory(['name' => 'Necklaces', 'slug' => 'necklaces', 'sort_order' => 4]);
        $mangalsutra = $this->makeProduct(['name' => 'Diamond Solitaire Mangalsutra', 'base_price' => 96000], $necklaces);
        $necklace = $this->makeProduct(['name' => 'Riviera Tennis Necklace'], $necklaces);

        $this->migration()->up();
        $this->migration()->up(); // re-running must not duplicate anything

        foreach (self::SLUGS as $slug) {
            $this->assertSame(1, Category::where('slug', $slug)->count(), $slug);
        }
        $this->assertTrue(Category::where('slug', 'mangalsutra')->value('sort_order') > 4);

        $mangalsutra->refresh();
        $this->assertSame('mangalsutra', $mangalsutra->category->slug);
        $this->assertEquals(96000, $mangalsutra->base_price);
        $this->assertSame($necklaces->id, $necklace->fresh()->category_id);

        $this->getJson('/api/categories/mangalsutra')->assertOk()
            ->assertJsonPath('products.data.0.name', 'Diamond Solitaire Mangalsutra');
        $this->getJson('/api/categories/nose-pins')->assertOk()
            ->assertJsonPath('products.data', []);
    }

    public function test_rolling_back_moves_them_back_and_never_deletes_a_product(): void
    {
        $necklaces = $this->makeCategory(['name' => 'Necklaces', 'slug' => 'necklaces']);
        $this->migration()->up();

        $mangalsutra = $this->makeProduct(
            ['name' => 'Rose Gold Heart Mangalsutra'],
            Category::where('slug', 'mangalsutra')->first(),
        );
        $nosePin = $this->makeProduct(['name' => 'Solitaire Nose Pin'], Category::where('slug', 'nose-pins')->first());

        $this->migration()->down();

        $this->assertSame($necklaces->id, $mangalsutra->fresh()->category_id);
        $this->assertNotNull($nosePin->fresh(), 'a product in a new category must survive a rollback');
        $this->assertTrue(Category::where('slug', 'nose-pins')->exists());
        $this->assertFalse(Category::where('slug', 'maang-tikka')->exists());
        $this->assertFalse(Category::where('slug', 'mangalsutra')->exists());
    }
}
