<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Product pages show each piece cut out onto plain navy where a cut-out exists. */
class NavyPieceDisplayTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_product_images_point_at_their_navy_cut_out_when_one_exists(): void
    {
        $product = $this->makeProduct();
        $withCutOut = basename(glob(public_path('images/navy/*.jpg'))[0]);
        ProductImage::create(['product_id' => $product->id, 'path' => "images/catalog/{$withCutOut}", 'sort_order' => 0]);
        ProductImage::create(['product_id' => $product->id, 'path' => 'images/catalog/no-cut-out-here.jpg', 'sort_order' => 1]);

        $images = collect($this->getJson("/api/products/{$product->slug}")->assertOk()->json('product.images'))
            ->keyBy('path');

        $this->assertSame("images/navy/{$withCutOut}", $images["images/catalog/{$withCutOut}"]['navy_path']);
        $this->assertNull($images['images/catalog/no-cut-out-here.jpg']['navy_path']);
    }

    public function test_every_navy_cut_out_has_its_original_photo(): void
    {
        foreach (glob(public_path('images/navy/*.jpg')) as $file) {
            $this->assertFileExists(public_path('images/catalog/'.basename($file)));
        }
    }

    public function test_product_cards_use_the_navy_cut_out_and_say_when_there_is_none(): void
    {
        $withCutOut = basename(glob(public_path('images/navy/*.jpg'))[0]);
        $onNavy = $this->makeProduct(['name' => 'Navy Piece']);
        ProductImage::create(['product_id' => $onNavy->id, 'path' => "images/catalog/{$withCutOut}", 'is_primary' => true, 'sort_order' => 0]);
        $framed = $this->makeProduct(['name' => 'Framed Piece']);
        ProductImage::create(['product_id' => $framed->id, 'path' => 'images/catalog/no-cut-out-here.jpg', 'is_primary' => true, 'sort_order' => 0]);

        $cards = collect($this->getJson('/api/search?q=Piece')->assertOk()->json('products'))->keyBy('slug');

        $this->assertSame("images/navy/{$withCutOut}", $cards[$onNavy->slug]['image']);
        $this->assertTrue($cards[$onNavy->slug]['image_on_navy']);
        $this->assertSame('images/catalog/no-cut-out-here.jpg', $cards[$framed->slug]['image']);
        $this->assertFalse($cards[$framed->slug]['image_on_navy']);
    }
}
