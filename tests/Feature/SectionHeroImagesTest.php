<?php

namespace Tests\Feature;

use App\Models\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * The rotating photos in a section page's header: the section's own photo and
 * its pieces' photos, largest first, never a missing file, and none at all
 * for a section with no photos (it keeps its plain dark header).
 */
class SectionHeroImagesTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private const DIR = 'images/test-hero';

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path(self::DIR));
        parent::tearDown();
    }

    /** A real JPEG of the given width, so the sharpness ranking has something to measure. */
    private function photo(string $name, int $width): string
    {
        File::ensureDirectoryExists(public_path(self::DIR));
        $path = self::DIR."/{$name}.jpg";
        $img = imagecreatetruecolor($width, 40);
        imagejpeg($img, public_path($path));
        imagedestroy($img);

        return $path;
    }

    public function test_a_category_header_rotates_its_photos_largest_first(): void
    {
        $category = $this->makeCategory(['slug' => 'rings-test', 'hero_image' => $this->photo('hero', 400)]);
        $a = $this->makeProduct([], $category);
        $a->images()->create(['path' => $this->photo('a1', 1100), 'is_primary' => true]);
        $a->images()->create(['path' => $this->photo('a2', 700), 'sort_order' => 1]);
        $a->images()->create(['path' => self::DIR.'/missing.jpg', 'sort_order' => 2]);
        $hidden = $this->makeProduct(['active' => false], $category);
        $hidden->images()->create(['path' => $this->photo('hidden', 2000), 'is_primary' => true]);

        $this->getJson('/api/categories/rings-test')->assertOk()
            ->assertJsonPath('hero_images', [self::DIR.'/a1.jpg', self::DIR.'/a2.jpg', self::DIR.'/hero.jpg']);

        // Filtering the grid does not change the header.
        $this->getJson('/api/categories/rings-test?diamond_type=polki')->assertOk()
            ->assertJsonPath('products.data', [])
            ->assertJsonPath('hero_images.0', self::DIR.'/a1.jpg');
    }

    public function test_the_header_holds_at_most_six_photos(): void
    {
        $category = $this->makeCategory(['slug' => 'many-test']);
        $product = $this->makeProduct([], $category);
        foreach (range(1, 8) as $i) {
            $product->images()->create(['path' => $this->photo("p{$i}", 100 * $i), 'sort_order' => $i]);
        }

        $images = $this->getJson('/api/categories/many-test')->json('hero_images');

        $this->assertCount(6, $images);
        $this->assertSame(self::DIR.'/p8.jpg', $images[0]);
    }

    public function test_a_section_without_photos_gets_none(): void
    {
        $this->makeCategory(['slug' => 'nose-pins-test']);
        Collection::create(['name' => 'Party', 'slug' => 'party-test', 'badge' => 'Occasion', 'active' => true]);

        $this->getJson('/api/categories/nose-pins-test')->assertOk()->assertJsonPath('hero_images', []);
        $this->getJson('/api/collections/party-test')->assertOk()->assertJsonPath('hero_images', []);
    }

    public function test_an_occasion_header_uses_its_pieces_photos(): void
    {
        $occasion = Collection::create(['name' => 'Wedding', 'slug' => 'wedding-test', 'badge' => 'Occasion', 'active' => true]);
        $product = $this->makeProduct();
        $product->images()->create(['path' => $this->photo('bridal', 900), 'is_primary' => true]);
        $occasion->products()->attach($product);

        $this->getJson('/api/collections/wedding-test')->assertOk()
            ->assertJsonPath('hero_images', [self::DIR.'/bridal.jpg'])
            ->assertJsonCount(1, 'products');
    }
}
