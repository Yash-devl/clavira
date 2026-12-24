<?php

namespace Tests\Feature;

use App\Mail\OfferMail;
use App\Mail\RateUpdateMail;
use App\Models\GoldRate;
use App\Models\Offer;
use App\Models\RateAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Handwritten list of 18 Dec: product codes (3), staff costing (5), reminder kinds (22). */
class PendingPointsTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_staff_get_the_code_list_and_the_next_free_serial(): void
    {
        $this->getJson('/api/admin/product-codes')->assertUnauthorized();
        $this->actingAs($this->makeAdmin());

        $codes = $this->getJson('/api/admin/product-codes')->assertOk()->json('codes');
        $this->assertSame('RG-ENG-SOL', $codes['Rings']['Engagement Rings'][0][1]);

        $this->getJson('/api/admin/product-codes/next?prefix=RG-ENG-SOL-18W')->assertOk()->assertJsonPath('code', 'RG-ENG-SOL-18W-0001');
        $this->makeProduct(['product_code' => 'RG-ENG-SOL-18W-0007']);
        $this->getJson('/api/admin/product-codes/next?prefix=RG-ENG-SOL-18W')->assertJsonPath('code', 'RG-ENG-SOL-18W-0008');
        $this->getJson('/api/admin/product-codes/next?prefix='.urlencode("x'; drop"))->assertStatus(422);
    }

    public function test_the_costing_calculator_matches_the_plan_worked_example(): void
    {
        GoldRate::create(['rate_24k' => 12489, 'rate_22k' => 11448, 'rate_18k' => 9367, 'rate_14k' => 7306, 'source' => 'manual', 'effective_at' => now()]);
        $this->actingAs($this->makeAdmin());

        $this->postJson('/api/admin/pricing/estimate', ['metal_type' => 'gold', 'purity' => 22, 'net_weight_g' => 10])
            ->assertOk()->assertJsonPath('quote.total', 132142);
        $this->postJson('/api/admin/pricing/estimate', ['metal_type' => 'gold'])->assertStatus(422);
    }

    public function test_the_regular_update_goes_weekly_to_those_who_asked(): void
    {
        Mail::fake();
        Storage::fake();
        RateAlert::create(['channel' => 'email', 'email' => 'w@example.com', 'karat' => 22, 'target_rate' => 1, 'weekly_updates' => true, 'consent_at' => now(), 'token' => 'a']);
        RateAlert::create(['channel' => 'email', 'email' => 'W@example.com', 'karat' => 18, 'target_rate' => 1, 'weekly_updates' => true, 'consent_at' => now(), 'token' => 'b']);
        RateAlert::create(['channel' => 'email', 'email' => 'n@example.com', 'karat' => 22, 'target_rate' => 1, 'weekly_updates' => false, 'consent_at' => now(), 'token' => 'c']);

        $this->actingAs($this->makeAdmin());
        $post = fn () => $this->postJson('/api/admin/gold-rates', ['rate_24k' => 12497, 'rate_22k' => 99999, 'rate_18k' => 9373, 'rate_14k' => 7311])->assertCreated();

        $post();
        Mail::assertSent(RateUpdateMail::class, 1); // one per address
        $post();
        Mail::assertSent(RateUpdateMail::class, 1); // not again within the week

        $this->travel(7)->days();
        $post();
        Mail::assertSent(RateUpdateMail::class, 2);
    }

    public function test_staff_can_announce_a_live_offer_to_subscribers_once(): void
    {
        Mail::fake();
        Storage::fake();
        RateAlert::create(['channel' => 'email', 'email' => 'o@example.com', 'karat' => 22, 'target_rate' => 1, 'offers' => true, 'consent_at' => now(), 'token' => 'a']);
        RateAlert::create(['channel' => 'email', 'email' => 'x@example.com', 'karat' => 22, 'target_rate' => 1, 'offers' => false, 'consent_at' => now(), 'token' => 'b']);
        $live = Offer::create(['title' => 'HDFC 5% off', 'terms' => 'T', 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay()]);
        $over = Offer::create(['title' => 'Old', 'terms' => 'T', 'starts_on' => now()->subDays(9), 'ends_on' => now()->subDay()]);

        $this->actingAs($this->makeAdmin());
        $this->getJson('/api/admin/offers')->assertOk()->assertJsonPath('subscribers', 1);
        $this->postJson("/api/admin/offers/{$over->id}/announce")->assertStatus(422);
        $this->postJson("/api/admin/offers/{$live->id}/announce")->assertOk()->assertJsonPath('sent', 1);
        Mail::assertSent(OfferMail::class, fn ($m) => $m->hasTo('o@example.com'));
        $this->postJson("/api/admin/offers/{$live->id}/announce")->assertStatus(409);
        Mail::assertSent(OfferMail::class, 1);
        $this->assertNotNull(collect($this->getJson('/api/admin/offers')->json('offers'))->firstWhere('id', $live->id)['announced_at']);
    }
}
