<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Free "search with a photo": fingerprints served, rebuilt by staff, page and model reachable. */
class SimilarSearchTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_the_shipped_index_covers_the_catalogue_and_serves_only_live_designs(): void
    {
        $shipped = json_decode(file_get_contents(resource_path('data/similar-index.json')), true);
        $this->assertSame('mobilenet_v3_small', $shipped['model']);
        $this->assertGreaterThanOrEqual(90, count($shipped['items']));

        Storage::fake();
        $on = $this->makeProduct(['slug' => 'lumiere-solitaire']);
        $this->makeProduct(['slug' => 'baguette-band', 'active' => false]);

        $items = $this->getJson('/api/similar-index')->assertOk()->json('items');
        $this->assertSame(['lumiere-solitaire'], array_column($items, 'slug'));
        $this->assertSame(1368, strlen($items[0]['v'])); // 1,024 bytes, base64
    }

    public function test_staff_rebuild_replaces_the_shipped_index(): void
    {
        Storage::fake();
        $p = $this->makeProduct(['slug' => 'new-piece']);
        ProductImage::create(['product_id' => $p->id, 'path' => 'images/catalog/x.jpg', 'is_primary' => true, 'sort_order' => 0]);

        $this->postJson('/api/admin/similar/index', ['model' => 'mobilenet_v3_small', 'items' => [['slug' => 'new-piece', 'v' => 'AAAA']]])->assertUnauthorized();
        $this->actingAs($this->makeAdmin());
        $this->getJson('/api/admin/similar/products')->assertOk()->assertJsonPath('products.0.photo', 'images/catalog/x.jpg');
        $this->postJson('/api/admin/similar/index', ['model' => 'other', 'items' => [['slug' => 'new-piece', 'v' => 'AAAA']]])->assertStatus(422);
        $this->postJson('/api/admin/similar/index', ['model' => 'mobilenet_v3_small', 'items' => [['slug' => 'new-piece', 'v' => '<script>']]])->assertStatus(422);
        $this->postJson('/api/admin/similar/index', ['model' => 'mobilenet_v3_small', 'items' => [['slug' => 'new-piece', 'v' => 'AAAA']]])->assertOk();

        $this->getJson('/api/similar-index')->assertJsonPath('items.0.slug', 'new-piece')->assertJsonPath('items.0.v', 'AAAA');
    }

    public function test_the_page_and_the_model_file_are_served(): void
    {
        $this->get('/similar')->assertOk()->assertSee('Search with a Photo');
        $this->get('/models/embedder/mobilenet_v3_small.tflite')->assertOk();
    }
}
