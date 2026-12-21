<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * The 2026_12_21 migration puts Vikash's renders on live products, so it is
 * replayed here: the new photo leads, the old ones stay in the gallery, a
 * second run adds nothing, and a rollback puts the old primary back.
 */
class JewelryServicesPhotosMigrationTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_21_000001_add_jewelry_services_product_photos.php');
    }

    public function test_the_new_photo_leads_and_the_old_ones_stay(): void
    {
        $cat = $this->makeCategory(['name' => 'Bracelets', 'slug' => 'bracelets']);
        $crossover = $this->makeProduct(['name' => 'Crossover Bangle Bracelet', 'slug' => 'crossover-bangle-bracelet'], $cat);
        $other = $this->makeProduct(['name' => 'Paperclip Diamond Bracelet', 'slug' => 'paperclip-diamond-bracelet'], $cat);
        $crossover->images()->delete();
        $old = $crossover->images()->create(['path' => 'images/catalog/p20_03.jpg', 'is_primary' => true, 'sort_order' => 0]);
        $otherBefore = $other->fresh()->primaryImage();

        $this->migration()->up();
        $this->migration()->up();

        $crossover->load('images');
        $this->assertSame('images/catalog/js-crossover-bangle-bracelet.jpg', $crossover->primaryImage());
        $this->assertSame(3, $crossover->images()->count());
        $this->assertSame(1, $crossover->images()->where('is_primary', true)->count());
        $this->assertSame(
            ['images/catalog/js-crossover-bangle-bracelet.jpg', 'images/catalog/js-crossover-bangle-bracelet-views.jpg', 'images/catalog/p20_03.jpg'],
            $crossover->images()->orderBy('sort_order')->pluck('path')->all(),
        );
        $this->assertSame($otherBefore, $other->fresh()->primaryImage());

        $this->migration()->down();

        $this->assertSame([$old->id], $crossover->images()->pluck('id')->all());
        $this->assertTrue((bool) ProductImage::find($old->id)->is_primary);
        $this->assertSame(0, (int) ProductImage::find($old->id)->sort_order);
    }

    public function test_every_photo_it_names_is_in_the_repo(): void
    {
        $source = file_get_contents(database_path('migrations/2026_12_21_000001_add_jewelry_services_product_photos.php'));
        preg_match_all("/'([a-z0-9-]+)' => (true|false)/", $source, $m, PREG_SET_ORDER);
        $this->assertCount(23, $m);
        foreach ($m as [, $slug, $views]) {
            $this->assertFileExists(public_path("images/catalog/js-{$slug}.jpg"));
            if ($views === 'true') {
                $this->assertFileExists(public_path("images/catalog/js-{$slug}-views.jpg"));
            }
        }
    }
}
