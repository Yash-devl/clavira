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

    public function test_library_designs_are_offered_only_while_their_picture_exists(): void
    {
        Storage::fake();
        $dir = public_path(\App\Http\Controllers\SimilarController::CAD_DIR);
        @mkdir($dir, 0777, true);
        $pic = $dir.'/TEST-LR-0001.jpg';
        file_put_contents($pic, 'x');
        $this->makeProduct(['slug' => 'p1']);

        try {
            $this->actingAs($this->makeAdmin());
            $this->assertContains('TEST-LR-0001', array_column($this->getJson('/api/admin/similar/products')->json('cad'), 'code'));
            $this->postJson('/api/admin/similar/index', ['model' => 'mobilenet_v3_small', 'items' => [['slug' => 'p1', 'v' => 'AAAA']],
                'cad' => [['code' => '../etc', 'v' => 'AAAA']]])->assertStatus(422);
            $this->postJson('/api/admin/similar/index', ['model' => 'mobilenet_v3_small', 'items' => [['slug' => 'p1', 'v' => 'AAAA']],
                'cad' => [['code' => 'TEST-LR-0001', 'v' => 'BBBB'], ['code' => 'GONE-0002', 'v' => 'CCCC']]])->assertOk()->assertJsonPath('cad_saved', 2);

            $cad = $this->getJson('/api/similar-index')->json('cad');
            $this->assertSame([['code' => 'TEST-LR-0001', 'image' => 'images/cad/TEST-LR-0001.jpg', 'v' => 'BBBB']], $cad);
        } finally {
            @unlink($pic);
            @rmdir($dir);
        }
    }

    public function test_get_this_made_carries_the_design_code(): void
    {
        $this->get('/custom-design?design=LR-0213')->assertOk();
    }

    public function test_the_shipped_library_covers_the_cad_pictures(): void
    {
        $codes = array_column(json_decode(file_get_contents(resource_path('data/cad-index.json')), true)['items'], 'code');
        $this->assertGreaterThanOrEqual(100, count($codes));
        foreach ($codes as $code) {
            $this->assertFileExists(public_path("images/cad/{$code}.jpg"));
        }
    }

    public function test_placeholder_phone_and_whatsapp_are_never_shown(): void
    {
        config(['clavira.whatsapp' => '919000000000', 'clavira.phone' => '+91 90000 00000']);
        $this->get('/')->assertOk()->assertDontSee('919000000000')->assertDontSee('90000 00000');

        config(['clavira.whatsapp' => '919812345678']);
        $this->get('/')->assertSee('919812345678');
    }
}
