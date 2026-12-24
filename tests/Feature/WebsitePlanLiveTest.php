<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The website-plan pages that need no database change: shop, search,
 * new arrivals, lab-grown and natural kept apart.
 */
class WebsitePlanLiveTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attrs = []): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'rings'], ['name' => 'Rings', 'sort_order' => 1]);

        return Product::create(array_merge([
            'category_id' => $cat->id,
            'name' => 'Test Ring',
            'slug' => 'test-ring-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'base_price' => 50000,
            'currency' => 'INR',
            'diamond_type' => 'lab_grown',
            'default_metal' => 'yellow',
            'default_purity' => 18,
            'active' => true,
        ], $attrs));
    }

    public function test_search_filters_by_metal_stone_and_purity(): void
    {
        $this->product(['name' => 'Plain Band', 'diamond_type' => 'none', 'default_purity' => 22]);
        $this->product(['name' => 'Lab Solitaire', 'default_metal' => 'white']);

        $this->getJson('/api/search?q=22kt')->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Plain Band');
        $this->getJson('/api/search?q=white lab')->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Lab Solitaire');
        $this->getJson('/api/search?q=ring')->assertJsonCount(2, 'products');
    }

    public function test_shop_filters_by_budget_and_new_and_hides_uncleared_ranges(): void
    {
        // Since 24 Dec Rajvira and Navira are shown; a range switched off in Admin must still stay hidden.
        \Illuminate\Support\Facades\Storage::fake();
        \App\Support\Ranges::setVisibility(['rajvira' => false, 'navira' => false]);
        $this->product(['name' => 'Cheap', 'base_price' => 20000]);
        $old = $this->product(['name' => 'Dear', 'base_price' => 300000]);
        $old->forceFill(['created_at' => now()->subDays(200)])->save();

        $this->getJson('/api/shop?max_price=50000')->assertOk()->assertJsonPath('products.total', 1);
        $this->getJson('/api/shop?new=1')->assertJsonPath('products.total', 1)->assertJsonPath('products.data.0.name', 'Cheap');
        $this->getJson('/api/shop?range=rajvira')->assertNotFound();
        $this->getJson('/api/shop?range=navira')->assertNotFound();
        $names = collect($this->getJson('/api/shop')->json('ranges'))->pluck('slug');
        $this->assertNotContains('rajvira', $names);
        $this->assertNotContains('navira', $names);
    }

    public function test_lab_grown_piece_offers_only_lab_grown_variants(): void
    {
        $p = $this->product();
        $lab = ProductVariant::create(['product_id' => $p->id, 'metal' => 'yellow', 'purity' => 18, 'diamond_type' => 'lab_grown', 'price_delta' => 0, 'sku' => 'V1-'.uniqid()]);
        $nat = ProductVariant::create(['product_id' => $p->id, 'metal' => 'yellow', 'purity' => 18, 'diamond_type' => 'natural', 'price_delta' => 90000, 'sku' => 'V2-'.uniqid()]);

        $ids = collect($this->getJson("/api/products/{$p->slug}")->json('product.variants'))->pluck('id');
        $this->assertEquals([$lab->id], $ids->all());

        $this->postJson('/api/cart', ['product_id' => $p->id, 'variant_id' => $nat->id, 'quantity' => 1])->assertStatus(422);
        $this->postJson('/api/cart', ['product_id' => $p->id, 'variant_id' => $lab->id, 'quantity' => 1])->assertOk();
    }

    public function test_new_pages_render(): void
    {
        foreach (['/shop', '/new-arrivals', '/bridal', '/about', '/faq', '/policies/cookies', '/search?q=ring', '/guides'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
