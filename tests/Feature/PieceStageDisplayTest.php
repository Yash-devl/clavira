<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Product pages show each piece cut out onto its dark stage where a cut-out exists. */
class PieceStageDisplayTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_product_images_point_at_their_stage_cut_out_when_one_exists(): void
    {
        $product = $this->makeProduct();
        $withCutOut = basename(glob(public_path('images/stage/*.jpg'))[0]);
        ProductImage::create(['product_id' => $product->id, 'path' => "images/catalog/{$withCutOut}", 'sort_order' => 0]);
        ProductImage::create(['product_id' => $product->id, 'path' => 'images/catalog/no-cut-out-here.jpg', 'sort_order' => 1]);

        $images = collect($this->getJson("/api/products/{$product->slug}")->assertOk()->json('product.images'))
            ->keyBy('path');

        $this->assertSame("images/stage/{$withCutOut}", $images["images/catalog/{$withCutOut}"]['stage_path']);
        $this->assertNull($images['images/catalog/no-cut-out-here.jpg']['stage_path']);
    }

    public function test_every_stage_cut_out_has_its_original_photo(): void
    {
        foreach (glob(public_path('images/stage/*.jpg')) as $file) {
            // Catalog photos, or a CAD design's render (the Oval ring is design SR-61).
            $name = basename($file);
            $this->assertTrue(is_file(public_path('images/catalog/'.$name)) || is_file(public_path('images/cad/'.$name)), $name);
        }
    }

    public function test_product_cards_use_the_stage_cut_out_and_say_when_there_is_none(): void
    {
        $withCutOut = basename(glob(public_path('images/stage/*.jpg'))[0]);
        $onStage = $this->makeProduct(['name' => 'Stage Piece']);
        ProductImage::create(['product_id' => $onStage->id, 'path' => "images/catalog/{$withCutOut}", 'is_primary' => true, 'sort_order' => 0]);
        $framed = $this->makeProduct(['name' => 'Framed Piece']);
        ProductImage::create(['product_id' => $framed->id, 'path' => 'images/catalog/no-cut-out-here.jpg', 'is_primary' => true, 'sort_order' => 0]);

        $cards = collect($this->getJson('/api/search?q=Piece')->assertOk()->json('products'))->keyBy('slug');

        $this->assertSame("images/stage/{$withCutOut}", $cards[$onStage->slug]['image']);
        $this->assertTrue($cards[$onStage->slug]['image_on_stage']);
        $this->assertSame('images/catalog/no-cut-out-here.jpg', $cards[$framed->slug]['image']);
        $this->assertFalse($cards[$framed->slug]['image_on_stage']);
    }
}
