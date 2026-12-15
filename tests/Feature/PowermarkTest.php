<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** The Powermark range: its four categories (2026_12_15_000002) and /powermark. */
class PowermarkTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    // Must match resources/js/data/powermark.js, which the menu links to.
    private const SLUGS = ['professional-brooches', 'ca-brooches', 'doctor-brooches', 'lawyer-brooches'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_15_000002_add_powermark_brooch_categories.php');
    }

    public function test_the_migration_adds_the_four_categories_once_and_touches_no_product(): void
    {
        Category::whereIn('slug', self::SLUGS)->delete();
        $ring = $this->makeProduct();

        $this->migration()->up();
        $this->migration()->up(); // re-running must not duplicate anything

        foreach (self::SLUGS as $slug) {
            $this->assertSame(1, Category::where('slug', $slug)->where('active', true)->count(), $slug);
            $this->getJson("/api/categories/{$slug}")->assertOk()->assertJsonPath('products.data', []);
        }
        $this->assertSame($ring->category_id, $ring->fresh()->category_id);
    }

    public function test_the_menu_slugs_match_the_categories_the_migration_creates(): void
    {
        $js = file_get_contents(resource_path('js/data/powermark.js'));
        preg_match_all("/slug: '([a-z-]+)'/", $js, $m);

        $this->assertSame(self::SLUGS, $m[1]);
    }

    public function test_rolling_back_never_deletes_a_product(): void
    {
        $brooch = $this->makeProduct(['name' => 'Caduceus Brooch'], Category::where('slug', 'doctor-brooches')->first());

        $this->migration()->down();

        $this->assertNotNull($brooch->fresh(), 'a product in a Powermark category must survive a rollback');
        $this->assertTrue(Category::where('slug', 'doctor-brooches')->exists());
        $this->assertFalse(Category::where('slug', 'lawyer-brooches')->exists());
    }

    public function test_the_powermark_page_is_listed_and_has_its_own_title(): void
    {
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/powermark</loc>', $sitemap);
        $this->assertStringContainsString('/category/ca-brooches</loc>', $sitemap);

        $page = $this->get('/powermark')->assertOk()->getContent();
        $this->assertStringContainsString('Powermark — Professional Brooches', $page);
        $this->assertStringNotContainsString('noindex', $page);
    }
}
