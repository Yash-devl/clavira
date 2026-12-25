<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_library_design_has_its_stage_picture_and_search_picture(): void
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
    }

    public function test_the_category_page_offers_its_designs_with_their_3d_models(): void
    {
        Category::create(['name' => 'Rings', 'slug' => 'rings']);
        config([
            'cad_showcase.categories.rings' => ['SR-01', 'SR-21', 'NOT-THERE'],
            'cad_showcase.models' => ['SR-01' => ['model' => '/models/tryon/sr-61.glb', 'rotation' => [-90, 0, 0]]],
        ]);

        $designs = $this->getJson('/api/categories/rings')->assertOk()->json('designs');

        $this->assertSame(['SR-01', 'SR-21'], array_column($designs, 'code'));
        $this->assertSame('images/cad-stage/SR-01.jpg', $designs[0]['image']);
        $this->assertSame('/models/tryon/sr-61.glb', $designs[0]['model']['model']);
        $this->assertSame('yellow', $designs[0]['model']['metal']);
        $this->assertNull($designs[1]['model']);
    }

    public function test_a_category_without_a_library_shows_none(): void
    {
        Category::create(['name' => 'Bangles', 'slug' => 'bangles']);

        $this->getJson('/api/categories/bangles')->assertOk()->assertJsonPath('designs', []);
    }

    public function test_the_home_page_shows_the_library_band_and_leads_categories_with_a_design(): void
    {
        Category::create(['name' => 'Rings', 'slug' => 'rings', 'active' => true, 'sort_order' => 1]);

        $home = $this->getJson('/api/home')->assertOk();

        $this->assertSame([['name' => 'Rings', 'slug' => 'rings', 'count' => 12]], $home->json('library.categories'));
        $this->assertStringStartsWith('images/showcase/categories/rings/', $home->json('library.images.0'));
        $this->assertStringStartsWith('images/showcase/categories/rings/', $home->json('categories.0.hero_image'));
    }
}
