<?php

namespace Tests\Feature;

use App\Mail\RateAlertMail;
use App\Models\DesignRequest;
use App\Models\GoldRate;
use App\Models\Offer;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RateAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Website plan P1/P2 tasks: search, listings, lab/natural, bulk upload, requests, alerts, offers, journal. */
class WebsitePlanFeaturesTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_search_finds_by_code_metal_stone_and_purity(): void
    {
        $ring = $this->makeProduct(['name' => 'Aurora Band', 'product_code' => 'RG-BND-PLN-22Y-0007',
            'diamond_type' => 'none', 'default_purity' => 22, 'default_metal' => 'yellow']);
        $this->makeProduct(['name' => 'Lab Halo', 'diamond_type' => 'lab_grown', 'default_purity' => 18]);

        $names = fn ($q) => collect($this->getJson('/api/search?q='.urlencode($q))->assertOk()->json('products'))->pluck('name')->all();

        $this->assertSame(['Aurora Band'], $names('rg-bnd-pln-22y'));
        $this->assertSame(['Aurora Band'], $names('22kt plain'));
        $this->assertSame(['Lab Halo'], $names('lab'));
        $this->assertContains('Aurora Band', $names('yellow'));
    }

    public function test_shop_filters_by_budget_range_and_new_and_hides_uncleared_ranges(): void
    {
        // Since 24 Dec Rajvira and Navira are shown; a range switched off in Admin must still stay hidden.
        \Illuminate\Support\Facades\Storage::fake();
        \App\Support\Ranges::setVisibility(['rajvira' => false, 'navira' => false]);
        $this->makeProduct(['name' => 'Cheap', 'base_price' => 40000, 'range' => 'hemvira']);
        $this->makeProduct(['name' => 'Dear', 'base_price' => 400000]);
        $old = $this->makeProduct(['name' => 'Old']);
        $old->forceFill(['created_at' => now()->subDays(200)])->save();

        $names = fn ($qs) => collect($this->getJson('/api/shop?'.$qs)->assertOk()->json('products.data'))->pluck('name')->sort()->values()->all();

        $this->assertSame(['Cheap'], $names('max_price=50000'));
        $this->assertSame(['Cheap'], $names('range=hemvira'));
        $this->assertSame(['Cheap', 'Dear'], $names('new='));
        $this->getJson('/api/shop?range=rajvira')->assertNotFound();
    }

    public function test_a_lab_grown_piece_offers_and_accepts_only_lab_grown(): void
    {
        $p = $this->makeProduct(['diamond_type' => 'lab_grown']);
        $lab = ProductVariant::create(['product_id' => $p->id, 'metal' => 'white', 'purity' => 18, 'diamond_type' => 'lab_grown', 'price_delta' => 0]);
        $nat = ProductVariant::create(['product_id' => $p->id, 'metal' => 'white', 'purity' => 18, 'diamond_type' => 'natural', 'price_delta' => 80000]);

        $types = collect($this->getJson('/api/products/'.$p->slug)->json('product.variants'))->pluck('diamond_type')->unique()->values()->all();
        $this->assertSame(['lab_grown'], $types);

        $this->postJson('/api/cart', ['product_id' => $p->id, 'variant_id' => $nat->id])->assertStatus(422);
        $this->postJson('/api/cart', ['product_id' => $p->id, 'variant_id' => $lab->id])->assertOk();
    }

    public function test_bulk_upload_previews_then_creates_hidden_products(): void
    {
        $this->makeCategory(['slug' => 'bangles', 'name' => 'Bangles']);
        $this->actingAs($this->makeAdmin());

        $csv = "product_code,name,category,range,default_purity,net_weight_g,diamond_type\n"
            ."BG-PLN-KDA-22Y-0001,Hemvira Kada,bangles,hemvira,22,10,none\n"
            ."bad code!,Broken,nowhere,,,,\n";
        $file = fn () => UploadedFile::fake()->createWithContent('sheet.csv', $csv);

        $this->post('/api/admin/products/import/preview', ['file' => $file()])->assertOk()
            ->assertJsonPath('errors', 1)->assertJsonPath('creates', 2);
        $this->post('/api/admin/products/import/commit', ['file' => $file()])->assertStatus(422);
        $this->assertSame(0, Product::count());

        $good = "product_code,name,category,range,default_purity,net_weight_g,diamond_type\nBG-PLN-KDA-22Y-0001,Hemvira Kada,Bangles,hemvira,22,10,none\n";
        $this->post('/api/admin/products/import/commit', ['file' => UploadedFile::fake()->createWithContent('s.csv', $good)])->assertOk();

        $p = Product::where('product_code', 'BG-PLN-KDA-22Y-0001')->firstOrFail();
        $this->assertFalse($p->active);
        $this->assertSame(10.0, $p->net_weight_g);
        $this->assertSame(1, $p->allVariants()->count());

        // Same code again updates, and a blank cell leaves the value alone.
        $again = "product_code,name,category,net_weight_g\nBG-PLN-KDA-22Y-0001,Hemvira Kada II,bangles,\n";
        $this->post('/api/admin/products/import/commit', ['file' => UploadedFile::fake()->createWithContent('s.csv', $again)])->assertOk();
        $this->assertSame('Hemvira Kada II', $p->fresh()->name);
        $this->assertSame(10.0, $p->fresh()->net_weight_g);
        $this->assertSame(1, Product::count());
    }

    public function test_design_and_makeover_requests_reach_staff(): void
    {
        $this->post('/api/design-requests', [
            'kind' => 'custom', 'name' => 'Asha', 'email' => 'a@example.com', 'phone' => '98200 11223',
            'jewellery_type' => 'Ring', 'metal' => 'yellow', 'purity' => 22, 'budget' => 80000,
            'photos' => [UploadedFile::fake()->image('idea.jpg')],
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->postJson('/api/design-requests', ['kind' => 'makeover', 'name' => 'B', 'email' => 'b@example.com', 'phone' => '1'])
            ->assertStatus(422); // a makeover needs a description

        $r = DesignRequest::firstOrFail();
        $this->assertCount(1, $r->photos);
        @unlink(public_path($r->photos[0]));

        $this->actingAs($this->makeAdmin());
        $this->getJson('/api/admin/design-requests')->assertOk()->assertJsonPath('new_count', 1);
        $this->patchJson('/api/admin/design-requests/'.$r->id, ['status' => 'quoted', 'quote_amount' => 92000, 'quote_valid_until' => now()->addDays(7)->toDateString()])
            ->assertOk()->assertJsonPath('request.status', 'quoted');
    }

    public function test_a_rate_alert_sends_once_when_a_later_rate_meets_the_target(): void
    {
        Mail::fake();
        $this->postJson('/api/rate-alerts', ['channel' => 'email', 'email' => 'c@example.com', 'karat' => 22, 'target_rate' => 11400])
            ->assertStatus(422); // consent is required
        $this->postJson('/api/rate-alerts', ['channel' => 'email', 'email' => 'c@example.com', 'karat' => 22,
            'target_rate' => 11400, 'consent' => true])->assertCreated();

        $this->travel(1)->minutes();
        $this->actingAs($this->makeAdmin());
        $post = fn ($r22) => $this->postJson('/api/admin/gold-rates', ['rate_24k' => 12497, 'rate_22k' => $r22, 'rate_18k' => 9373, 'rate_14k' => 7311])->assertCreated();

        $post(11448);                       // above target: nothing
        Mail::assertNothingSent();

        $this->travel(1)->minutes();
        $post(11390);                       // at/below: one message, then off
        Mail::assertSent(RateAlertMail::class, 1);
        $this->assertFalse(RateAlert::first()->active);

        $this->travel(1)->minutes();
        $post(11300);
        Mail::assertSent(RateAlertMail::class, 1);
    }

    public function test_only_current_offers_and_published_posts_are_public(): void
    {
        Offer::create(['title' => 'Now', 'terms' => 'T', 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay()]);
        Offer::create(['title' => 'Over', 'terms' => 'T', 'starts_on' => now()->subDays(9), 'ends_on' => now()->subDay()]);
        Offer::create(['title' => 'Off', 'terms' => 'T', 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay(), 'active' => false]);
        $this->assertSame(['Now'], collect($this->getJson('/api/offers')->json('offers'))->pluck('title')->all());

        $this->actingAs($this->makeAdmin());
        $this->postJson('/api/admin/posts', ['type' => 'care', 'title' => 'Caring for Kundan', 'body' => 'Keep it dry.', 'published' => true])->assertCreated();
        $this->postJson('/api/admin/posts', ['type' => 'news', 'title' => 'Draft news', 'published' => false])->assertCreated();

        $this->assertSame(['Caring for Kundan'], collect($this->getJson('/api/posts')->json('posts.data'))->pluck('title')->all());
        $this->getJson('/api/posts/caring-for-kundan')->assertOk()->assertJsonPath('post.body', 'Keep it dry.');
        $this->getJson('/api/posts/draft-news')->assertNotFound();
    }
}
