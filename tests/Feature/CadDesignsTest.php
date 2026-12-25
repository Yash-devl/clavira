<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\CadDesigns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadDesignsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CadDesigns::flush();
    }

    private function only(array $picks, array $catalog = [], array $models = []): void
    {
        config(['cad_showcase.categories' => $picks, 'cad_showcase.catalog' => $catalog, 'cad_showcase.models' => $models]);
        CadDesigns::flush();
    }

    public function test_every_picked_design_has_its_pictures_and_every_model_file_exists(): void
    {
        foreach (config('cad_showcase.categories') as $codes) {
            foreach ($codes as $code) {
                $this->assertFileExists(public_path("images/cad-stage/{$code}.jpg"));
                $this->assertFileExists(public_path("images/cad/{$code}.jpg"));
            }
        }
        foreach (config('cad_showcase.models') as $code => $piece) {
            $this->assertFileExists(public_path(ltrim($piece['model'], '/')), $code);
        }
        // The catalog only names designs that have a picture.
        $catalog = json_decode(file_get_contents(resource_path('data/cad-catalog.json')), true);
        $this->assertGreaterThan(1000, count($catalog));
        foreach (array_slice(array_keys($catalog), 0, 50) as $code) {
            $this->assertFileExists(public_path("images/cad/{$code}.jpg"));
        }
    }

    public function test_the_category_lists_its_designs_after_its_products_picks_first(): void
    {
        Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $this->only(['rings' => ['SR-21', 'NOT-THERE']], ['SR-01' => 'rings', 'SR-21' => 'rings', 'L03-ER-323' => 'earrings'],
            ['SR-21' => ['model' => '/models/tryon/sr-61.glb', 'rotation' => [-90, 0, 0]]]);

        $designs = $this->getJson('/api/categories/rings')->assertOk()->json('designs');

        $this->assertSame(['SR-21', 'SR-01'], array_column($designs['data'], 'code'));
        $this->assertSame(2, $designs['total']);
        $first = $designs['data'][0];
        $this->assertSame('design', $first['kind']);
        $this->assertSame('Ring Design SR-21', $first['name']);
        $this->assertSame('/design/SR-21', $first['url']);
        $this->assertSame('images/cad-stage/SR-21.jpg', $first['image']);
        $this->assertTrue($first['on_request']);
        $this->assertSame('yellow', $first['model']['metal']);
        $this->assertNull($designs['data'][1]['model']);

        // Designs have no stone type or price, so those filters leave them out.
        $this->assertSame(0, $this->getJson('/api/categories/rings?diamond_type=natural')->json('designs.total'));
    }

    public function test_designs_page_through_24_at_a_time(): void
    {
        Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $codes = array_slice(array_keys(array_filter(json_decode(file_get_contents(resource_path('data/cad-catalog.json')), true),
            fn ($slug, $code) => $slug === 'rings' && is_file(public_path("images/cad-stage/{$code}.jpg")), ARRAY_FILTER_USE_BOTH)), 0, 30);
        $this->only([], array_fill_keys($codes, 'rings'));

        $page2 = $this->getJson('/api/categories/rings?page=2')->assertOk()->json('designs');

        $this->assertSame(count($codes), $page2['total']);
        $this->assertSame(2, $page2['current_page']);
        $this->assertCount(count($codes) - 24, $page2['data']);
    }

    public function test_a_design_has_its_own_page_and_seo(): void
    {
        Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $this->only(['rings' => ['SR-01', 'SR-21']]);

        $res = $this->getJson('/api/designs/sr-01')->assertOk();
        $res->assertJsonPath('design.code', 'SR-01')
            ->assertJsonPath('design.image_alt', 'images/cad/SR-01.jpg')
            ->assertJsonPath('category.slug', 'rings')
            ->assertJsonPath('more.0.code', 'SR-21');
        $this->getJson('/api/designs/NOPE-1')->assertNotFound();
        // The large close-up picture is offered only once it has been made.
        $hd = is_file(public_path('images/cad-hd/SR-01.webp')) ? 'images/cad-hd/SR-01.webp' : null;
        $res->assertJsonPath('design.image_hd', $hd);

        $page = $this->get('/design/SR-01')->assertOk()->getContent();
        $this->assertStringContainsString('Ring Design SR-01', $page);
        $this->assertStringNotContainsString('noindex', $page);
    }

    public function test_search_and_shop_include_designs(): void
    {
        $this->only(['rings' => ['SR-01', 'SR-21'], 'earrings' => ['L03-ER-323']]);

        $this->assertSame(['SR-21'], array_column($this->getJson('/api/search?q=sr-21')->json('designs'), 'code'));
        $this->assertSame(['L03-ER-323'], array_column($this->getJson('/api/search?q=earrings')->json('designs'), 'code'));
        $this->assertSame(['SR-01', 'SR-21'], array_column($this->getJson('/api/search?q=gold ring')->json('designs'), 'code'));

        $this->assertSame(['SR-01', 'L03-ER-323', 'SR-21'], array_column($this->getJson('/api/shop')->json('designs.data'), 'code'));
        $this->assertSame(['L03-ER-323'], array_column($this->getJson('/api/shop?category=earrings')->json('designs.data'), 'code'));
        $this->assertSame(['SR-21'], array_column($this->getJson('/api/shop?q=SR-21')->json('designs.data'), 'code'));
        $this->assertSame([], $this->getJson('/api/shop?stone=natural')->json('designs.data'));
    }

    public function test_the_home_page_fills_with_designs_and_drops_categories_with_nothing_to_show(): void
    {
        Category::create(['name' => 'Rings', 'slug' => 'rings', 'active' => true, 'sort_order' => 1]);
        Category::create(['name' => 'Bangles', 'slug' => 'bangles', 'active' => true, 'sort_order' => 2, 'hero_image' => 'images/catalog/bangles.jpg']);

        $home = $this->getJson('/api/home')->assertOk();

        $this->assertSame(['rings'], array_column($home->json('categories'), 'slug'));
        $this->assertStringStartsWith('images/showcase/categories/rings/', $home->json('categories.0.hero_image'));
        $this->assertCount(8, $home->json('featured'));
        $this->assertSame('design', $home->json('featured.0.kind'));
        $this->assertCount(8, $home->json('new_arrivals'));
        $this->assertNull($home->json('library'));
    }

    public function test_the_switch_hides_older_products_and_puts_them_back(): void
    {
        $cat = Category::create(['name' => 'Rings', 'slug' => 'rings']);
        $make = fn ($slug) => Product::create(['category_id' => $cat->id, 'name' => $slug, 'slug' => $slug, 'sku' => strtoupper($slug), 'base_price' => 1000, 'active' => true]);
        $ring = $make('oval-lab-grown-ring');
        $other = $make('old-piece');
        $ring->images()->create(['path' => 'images/catalog/p48_02.jpg', 'is_primary' => true]);

        $migration = require database_path('migrations/2026_12_25_000001_show_cad_designs_in_place_of_older_products.php');
        $migration->up();

        $this->assertFalse($other->fresh()->active);
        $this->assertTrue($ring->fresh()->active);
        $this->assertSame(['images/cad/SR-61.jpg'], $ring->fresh()->images->pluck('path')->all());

        $migration->down();

        $this->assertTrue($other->fresh()->active);
        $this->assertSame(['images/catalog/p48_02.jpg'], $ring->fresh()->images->pluck('path')->all());
        @unlink(storage_path('app/cad-switch-2026-12-25.json'));
    }
}
