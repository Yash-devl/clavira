<?php

namespace Tests\Feature;

use App\Models\GoldRate;
use App\Services\GoldRateService;
use App\Support\GoldFeed;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Vikash, 28 Dec 2026: update the gold rate automatically every day at 2:00 am IST. */
class GoldFeedTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private array $answer = [];

    private const FEED = 'https://api.metals.test/v1/metal/authority?authority=ibja&currency=INR&unit=g';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function feedAnswers(array $json): void
    {
        $this->answer = $json;
        Http::fake(['api.metals.test/*' => fn () => Http::response($this->answer)]);
        GoldFeed::save(true, self::FEED, 'secret-key-123');
    }

    private function rate(float $r24, string $source, Carbon $at): GoldRate
    {
        return GoldRate::create(GoldRate::fromPure($r24) + [
            'source' => $source, 'rate_date' => $at->copy()->tz('Asia/Kolkata')->toDateString(), 'effective_at' => $at,
        ]);
    }

    public function test_the_fetch_is_scheduled_daily_at_2am_india_time(): void
    {
        $event = collect(app(Schedule::class)->events())->firstWhere('description', 'clavira:gold-rate-fetch');

        $this->assertSame('0 2 * * *', $event->expression);
        $this->assertSame('Asia/Kolkata', $event->timezone);
    }

    public function test_first_visit_after_2am_ist_publishes_the_ibja_rate_dated_in_india(): void
    {
        // 27 Dec 20:45 UTC = 28 Dec 02:15 IST. Live's last rate is days old and
        // far lower (goldprice.org's), so the jump guard must let this through.
        Carbon::setTestNow(Carbon::parse('2026-12-27 20:45:00', 'UTC'));
        $this->rate(10752.14, 'goldprice', Carbon::parse('2026-12-22 03:15:45', 'UTC'));
        $this->feedAnswers(['status' => 'success', 'authority' => 'ibja', 'currency' => 'INR', 'unit' => 'g',
            'rates' => ['gold_am' => 12650.5, 'gold_pm' => 12701.0]]);

        $this->getJson('/api/gold-rate')->assertOk()
            ->assertJsonPath('gold_rate.rate_24k', 12701)
            ->assertJsonPath('gold_rate.source', 'ibja');

        $this->assertSame('2026-12-28', GoldRate::latest_rate()->rate_date->toDateString());
        Http::assertSent(fn ($r) => str_contains($r->url(), 'api_key=secret-key-123'));
        $this->assertSame('published', GoldFeed::lastAttempt()['outcome']);
    }

    public function test_a_rate_published_since_2am_ist_is_not_fetched_again(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 06:00:00', 'UTC')); // 11:30 IST
        $this->rate(12700, 'manual', Carbon::parse('2026-12-27 21:00:00', 'UTC')); // 02:30 IST
        $this->feedAnswers(['currency' => 'INR', 'unit' => 'g', 'metals' => ['ibja_gold' => 12800]]);

        $this->getJson('/api/gold-rate')->assertOk()->assertJsonPath('gold_rate.source', 'manual');
        Http::assertNothingSent();
    }

    public function test_a_staff_rate_for_the_same_day_is_never_overwritten(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 06:00:00', 'UTC'));
        $manual = $this->rate(12700, 'manual', Carbon::parse('2026-12-28 05:00:00', 'UTC'));
        $this->feedAnswers(['currency' => 'INR', 'unit' => 'g', 'metals' => ['ibja_gold' => 12800]]);

        $this->artisan('clavira:gold-rate-fetch')->assertSuccessful();

        $this->assertEquals(12700, $manual->fresh()->rate_24k);
        $this->assertSame(2, GoldRate::count());
    }

    public function test_implausible_and_wrong_currency_figures_are_refused(): void
    {
        $this->rate(12700, 'manual', now()->subDay());

        $this->feedAnswers(['currency' => 'INR', 'unit' => 'g', 'metals' => ['ibja_gold' => 127.0]]);
        $this->artisan('clavira:gold-rate-fetch')->assertFailed();
        $this->assertSame(1, GoldRate::count());

        $this->feedAnswers(['currency' => 'USD', 'unit' => 'g', 'metals' => ['ibja_gold' => 12700]]);
        $this->artisan('clavira:gold-rate-fetch')->assertFailed();
        $this->assertSame(1, GoldRate::count());
        $this->assertSame('failed', GoldFeed::lastAttempt()['outcome']);
    }

    public function test_a_day_on_day_jump_is_refused_and_shown_to_staff(): void
    {
        $this->rate(12700, 'ibja', now()->subHours(20));
        $this->feedAnswers(['currency' => 'INR', 'unit' => 'g', 'metals' => ['ibja_gold' => 16500]]);

        $this->artisan('clavira:gold-rate-fetch')->assertFailed();
        $this->assertSame('rejected', GoldFeed::lastAttempt()['outcome']);
        $this->assertSame(1, GoldRate::count());
    }

    public function test_with_no_licensed_feed_the_indicative_benchmark_runs_by_default(): void
    {
        config(['clavira.gold_rate.indicative' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-28 09:00:00', 'UTC'));
        $this->rate(10752.14, 'goldprice', Carbon::parse('2026-12-22 03:15:45', 'UTC'));

        $this->assertTrue(GoldFeed::enabled());
        $this->assertTrue(GoldFeed::isIndicative());

        // 10,775.45 international + 15% import duty = 12,391.77; 22K at 91.6%.
        $this->getJson('/api/gold-rate')->assertOk()
            ->assertJsonPath('gold_rate.source', 'indicative')
            ->assertJsonPath('gold_rate.rate_24k', 12391.77);

        $this->assertEquals(GoldRate::fromPure(12391.77)['rate_22k'], GoldRate::latest_rate()->rate_22k);
        $this->assertSame('2026-12-28', GoldRate::latest_rate()->rate_date->toDateString());
    }

    public function test_a_stale_indicative_price_is_refused(): void
    {
        config(['clavira.gold_rate.indicative' => true]);
        $this->rate(12300, 'manual', now()->subDay());
        // The TestCase fake answers first; swap in this one.
        $this->app->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
        Http::fake(['xaus.com/*' => Http::response([
            'xau' => ['price' => 10775.45, 'currency' => 'INR', 'unit' => 'gram'],
            'data_state' => ['status' => 'stale'],
        ])]);

        $this->artisan('clavira:gold-rate-fetch')->assertFailed();
        $this->assertSame(1, GoldRate::count());
    }

    public function test_admin_can_switch_the_indicative_rate_off(): void
    {
        config(['clavira.gold_rate.indicative' => true]);
        $this->actingAs($this->makeAdmin());

        $this->getJson('/api/admin/gold-feed')->assertJsonPath('indicative', true)->assertJsonPath('active', true);
        $this->putJson('/api/admin/gold-feed', ['enabled' => false, 'url' => ''])->assertJsonPath('active', false);
        $this->assertFalse(app(GoldRateService::class)->autoFetchEnabled());
    }

    public function test_admin_saves_the_feed_without_ever_showing_the_key(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->putJson('/api/admin/gold-feed', ['enabled' => true, 'url' => 'https://data-asg.goldprice.org/dbXRates/INR'])
            ->assertStatus(422);

        $this->putJson('/api/admin/gold-feed', ['enabled' => true, 'url' => self::FEED, 'api_key' => 'secret-key-123'])
            ->assertOk()
            ->assertJsonPath('has_key', true)
            ->assertJsonPath('active', true)
            ->assertJsonPath('run_at', '02:00 IST')
            ->assertDontSee('secret-key-123');

        $this->assertStringNotContainsString('secret-key-123', Storage::get(GoldFeed::FILE));
        $this->assertSame('secret-key-123', GoldFeed::apiKey());

        // Saving again without a key keeps the stored one.
        $this->putJson('/api/admin/gold-feed', ['enabled' => true, 'url' => self::FEED])->assertJsonPath('has_key', true);

        $this->actingAs($this->makeCustomer());
        $this->getJson('/api/admin/gold-feed')->assertForbidden();
    }

    public function test_fetch_now_runs_with_the_safeguards(): void
    {
        $this->actingAs($this->makeAdmin());
        $this->rate(12600, 'manual', now()->subDays(2));
        $this->feedAnswers(['currency' => 'INR', 'unit' => 'g', 'metals' => ['ibja_gold' => 12701]]);

        $this->postJson('/api/admin/gold-feed/run')->assertOk()
            ->assertJsonPath('published', true)
            ->assertJsonPath('current.rate_24k', 12701);
    }
}
