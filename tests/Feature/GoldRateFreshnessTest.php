<?php

namespace Tests\Feature;

use App\Models\GoldRate;
use App\Services\GoldRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoldRateFreshnessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local'); // the feed records its last attempt in storage
    }

    private function seedRate(array $overrides = []): GoldRate
    {
        return GoldRate::create(array_merge(
            GoldRate::fromPure(12400.00),
            ['source' => 'test', 'rate_date' => today()->toDateString(), 'effective_at' => now()],
            $overrides,
        ));
    }

    /** Switch the automatic feed on, as the server will once IBJA is subscribed. */
    private function enableFeed(string $url = 'https://feed.ibja.test/rates', string $source = 'ibja'): void
    {
        config([
            'clavira.gold_rate.auto_fetch' => true,
            'clavira.gold_rate.source_url' => $url,
            'clavira.gold_rate.source' => $source,
        ]);
    }

    /**
     * Website plan, Dec 2026: goldprice.org ran ~13% below IBJA, so until the
     * IBJA subscription is active nothing is fetched and the staff-entered rate
     * stays, with its date.
     */
    public function test_auto_fetch_is_off_by_default_and_the_entered_rate_stays(): void
    {
        $this->seedRate(GoldRate::fromPure(12497.00) + [
            'source' => 'manual',
            'rate_date' => today()->subDays(3)->toDateString(),
            'effective_at' => now()->subDays(3),
        ]);

        $this->getJson('/api/gold-rate')->assertOk()
            ->assertJsonPath('gold_rate.source', 'manual')
            ->assertJsonPath('gold_rate.rate_24k', 12497);

        $this->getJson('/api/gold-rate/history')->assertOk();
        $this->getJson('/api/home')->assertOk();

        Http::assertNothingSent();

        $this->artisan('clavira:gold-rate-fetch')->assertSuccessful();
        $this->assertSame(1, GoldRate::count());
    }

    /** IBJA lists its own figure per purity (per 10 g); each is kept as published. */
    public function test_an_ibja_style_feed_keeps_each_published_purity(): void
    {
        $this->enableFeed('https://ibja-feed.example.test/rates', 'ibja');
        Http::fake(['ibja-feed.example.test/*' => Http::response([
            'date' => '2026-12-18',
            'Gold999' => 124970, 'Gold995' => 124470, 'Gold916' => 114480,
            'Gold750' => 93730, 'Gold585' => 73110, 'Silver999' => 1950000,
        ])]);

        $this->seedRate(['rate_date' => today()->subDay()->toDateString(), 'effective_at' => now()->subDay()]);

        $this->artisan('clavira:gold-rate-fetch')->assertSuccessful();

        $rate = GoldRate::latest_rate();
        $this->assertSame('ibja', $rate->source);
        $this->assertSame(12497.0, $rate->rate_24k);
        $this->assertSame(11448.0, $rate->rate_22k);   // IBJA's own 916, not 24kt × fineness
        $this->assertSame(9373.0, $rate->rate_18k);
        $this->assertSame(7311.0, $rate->rate_14k);
    }

    public function test_a_list_shaped_ibja_feed_is_understood_too(): void
    {
        $this->enableFeed('https://ibja-list.example.test/rates', 'ibja');
        Http::fake(['ibja-list.example.test/*' => Http::response(['rates' => [
            ['metal' => 'Silver', 'purity' => '999', 'rate' => 1950000],
            ['metal' => 'Gold', 'purity' => '999', 'rate' => 124970],
            ['metal' => 'Gold', 'purity' => '916', 'rate' => 114480],
        ]])]);

        $rates = app(GoldRateService::class)->fetchRates();

        $this->assertSame(12497.0, $rates['rate_24k']);
        $this->assertSame(11448.0, $rates['rate_22k']);
    }

    public function test_goldprice_org_is_never_used_even_if_configured(): void
    {
        $this->enableFeed('https://data-asg.goldprice.org/dbXRates/INR', 'goldprice');
        $this->seedRate(['rate_date' => today()->subDay()->toDateString(), 'effective_at' => now()->subDay()]);

        $this->assertFalse(app(\App\Services\GoldRateService::class)->autoFetchEnabled());
        $this->getJson('/api/gold-rate')->assertOk();
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'goldprice'));
    }

    public function test_a_stale_rate_self_heals_to_todays_on_read(): void
    {
        $this->enableFeed();
        $this->seedRate([
            'rate_date' => today()->subDay()->toDateString(),
            'effective_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/gold-rate')->assertOk()
            ->assertJsonPath('gold_rate.source', 'ibja');

        // faked feed: 385864.05 / 31.1034768 per gram
        $this->assertEqualsWithDelta(12405.82, $response->json('gold_rate.rate_24k'), 0.01);

        $this->assertTrue(GoldRate::latest_rate()->rate_date->isToday());
    }

    public function test_a_fresh_rate_is_left_alone_and_no_fetch_happens(): void
    {
        $this->enableFeed();
        $this->seedRate(GoldRate::fromPure(12000.00));

        $response = $this->getJson('/api/gold-rate')->assertOk();
        $this->assertEqualsWithDelta(12000.0, $response->json('gold_rate.rate_24k'), 0.001);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'goldprice'));
    }

    public function test_the_cooldown_stops_a_failing_feed_from_being_hammered(): void
    {
        // The base TestCase already stubs goldprice with a SUCCESS response and
        // earlier-registered stubs win, so a same-URL 403 override would never
        // fire. Point the service at a host only this test knows about.
        $this->enableFeed('https://feed-down.example.test/rates');
        Http::fake(['feed-down.example.test/*' => Http::response('Forbidden', 403)]);

        $this->seedRate([
            'rate_date' => today()->subDay()->toDateString(),
            'effective_at' => now()->subDay(),
        ]);

        $service = app(GoldRateService::class);
        $service->ensureFresh();
        $service->ensureFresh();
        $service->ensureFresh();

        // retry(2) inside ONE attempt is fine; a second attempt is not.
        $sent = collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), 'feed-down'))->count();
        $this->assertLessThanOrEqual(2, $sent);
        $this->assertGreaterThanOrEqual(1, $sent);

        // The stale rate survives — never wiped by a failed fetch.
        $this->assertSame(12400.0, GoldRate::latest_rate()->rate_24k);
    }

    public function test_the_sanity_guard_refuses_wild_moves_without_force(): void
    {
        $this->seedRate(GoldRate::fromPure(7500.00) + ['rate_date' => today()->subDay()->toDateString(), 'effective_at' => now()->subDay()]);

        $service = app(GoldRateService::class);

        $this->assertNull($service->publish(12405.94));            // +65% → refused
        $this->assertSame(7500.0, GoldRate::latest_rate()->rate_24k);

        $this->assertNotNull($service->publish(12405.94, force: true));
        $this->assertSame(12405.94, GoldRate::latest_rate()->rate_24k);
    }

    /**
     * Exactly the live situation found on 2026-12-14: clavira.in had served
     * rate_24k 7450 dated 2026-07-15 since launch. A flat 20% guard measured
     * against that baseline refused every catch-up towards ~12,400 as a ~66%
     * move — and refusing kept the baseline stale, which kept it refusing. The
     * guard was a one-way ratchet that locked itself shut.
     */
    public function test_a_long_stale_baseline_no_longer_locks_out_the_catch_up(): void
    {
        $this->seedRate(GoldRate::fromPure(7450.00) + [
            'rate_date' => today()->subDays(152)->toDateString(),
            'effective_at' => now()->subDays(152),
        ]);

        $published = app(GoldRateService::class)->publish(12405.94);

        $this->assertNotNull($published, 'A five-month-stale rate is still locked out of catching up.');
        $this->assertSame(12405.94, GoldRate::latest_rate()->rate_24k);
    }

    /** Widening with age must not turn the guard off — a broken feed is still refused. */
    public function test_the_widened_band_still_refuses_a_broken_feed(): void
    {
        $this->seedRate(GoldRate::fromPure(12400.00) + [
            'rate_date' => today()->subDays(3)->toDateString(),
            'effective_at' => now()->subDays(3),
        ]);

        // 3 days of slack allows 60%; a feed returning ten times the real rate
        // is 900% and must still be rejected.
        $this->assertNull(app(GoldRateService::class)->publish(124000.00));
        $this->assertSame(12400.0, GoldRate::latest_rate()->rate_24k);
    }
}
