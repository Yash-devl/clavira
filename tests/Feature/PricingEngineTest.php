<?php

namespace Tests\Feature;

use App\Models\GoldRate;
use App\Models\Order;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/** Website plan, step 2: one pricing engine behind page, cart and checkout. */
class PricingEngineTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private function ibjaRate(float $rate22 = 11448): GoldRate
    {
        return GoldRate::create(array_merge(GoldRate::fromPure(12497), [
            'rate_22k' => $rate22, 'rate_silver' => 210,
            'source' => 'manual', 'rate_date' => '2026-12-18', 'effective_at' => now(),
        ]));
    }

    private function hemviraPiece(array $overrides = [])
    {
        return $this->makeProduct(array_merge([
            'base_price' => 125000, 'range' => 'hemvira', 'product_code' => 'BG-PLN-KDA-22Y-0001',
            'default_purity' => 22, 'net_weight_g' => 10, 'diamond_type' => 'none', 'bis_hallmarked' => true,
        ], $overrides));
    }

    private function shippingForm(): array
    {
        return [
            'name' => 'Test Customer', 'email' => 'buyer@example.com', 'phone_country_code' => '+91',
            'phone' => '9820011223', 'line1' => '14 Test Road', 'city' => 'Mumbai',
            'state' => 'Maharashtra', 'postal_code' => '400001', 'country' => 'IN',
        ];
    }

    /** The worked example in the plan: must total ₹1,32,142 to the rupee. */
    public function test_the_worked_example_totals_132142(): void
    {
        $this->ibjaRate();
        $quote = app(PricingService::class)->quote($this->hemviraPiece());

        $this->assertFalse($quote['on_request']);
        $amounts = array_column($quote['lines'], 'amount', 'key');
        $this->assertSame(['metal' => 114480, 'making' => 13738, 'hallmark' => 75], $amounts);
        $this->assertSame(128293, $quote['subtotal']);
        $this->assertSame(3849, $quote['gst']);
        $this->assertSame(132142, $quote['total']);
    }

    public function test_missing_weight_or_diamond_rate_is_price_on_request(): void
    {
        $this->ibjaRate();
        $pricing = app(PricingService::class);

        $this->assertTrue($pricing->quote($this->hemviraPiece(['net_weight_g' => null]))['on_request']);

        $diamond = $this->hemviraPiece(['product_code' => 'RG-ENG-SOL-18Y-0001', 'default_purity' => 18,
            'diamond_type' => 'natural', 'diamond_carats' => 0.5]);
        $q = $pricing->quote($diamond);
        $this->assertTrue($q['on_request']);
        $this->assertSame('no diamond rate', $q['reason']);

        $diamond->update(['diamond_rate_per_ct' => 80000]);
        $q = $pricing->quote($diamond->fresh());
        $this->assertFalse($q['on_request']);
        $this->assertSame(40000, array_column($q['lines'], 'amount', 'key')['diamonds']);
    }

    public function test_making_override_beats_range_and_silver_uses_its_own_rate_and_fee(): void
    {
        $this->ibjaRate();
        $pricing = app(PricingService::class);

        $q = $pricing->quote($this->hemviraPiece(['making_pct' => 8]));
        $this->assertSame(9158, array_column($q['lines'], 'amount', 'key')['making']);

        $silver = $this->hemviraPiece(['product_code' => 'RG-SLV-0001', 'metal_type' => 'silver', 'net_weight_g' => 20]);
        $amounts = array_column($pricing->quote($silver)['lines'], 'amount', 'key');
        $this->assertSame(4200, $amounts['metal']);     // 20 g × ₹210
        $this->assertSame(35, $amounts['hallmark']);
    }

    public function test_with_the_engine_off_the_cart_keeps_charging_the_fixed_price(): void
    {
        $this->ibjaRate();
        $piece = $this->hemviraPiece();

        $this->postJson('/api/cart', ['product_id' => $piece->id])->assertOk()
            ->assertJsonPath('subtotal', 125000);
        $this->getJson('/api/products/'.$piece->slug)->assertOk()->assertJsonPath('pricing', null);
    }

    public function test_with_the_engine_on_cart_and_checkout_use_it_and_reprice_on_a_rate_move(): void
    {
        config(['clavira.pricing.engine' => true]);
        $rate = $this->ibjaRate();
        $piece = $this->hemviraPiece();
        $this->actingAs($this->makeCustomer());

        $this->getJson('/api/products/'.$piece->slug)->assertOk()
            ->assertJsonPath('pricing.default.total', 132142);

        $this->postJson('/api/cart', ['product_id' => $piece->id])->assertOk()
            ->assertJsonPath('subtotal', 128293);

        // Gold moves between cart and payment: checkout stops and shows the new price.
        $rate->update(['rate_22k' => 11500]);
        $this->postJson('/api/checkout', $this->shippingForm())->assertStatus(409)
            ->assertJsonPath('prices_changed', true);
        $this->assertSame(0, Order::count());

        // Second attempt, at the new price, goes through with a 15-minute hold.
        $this->postJson('/api/checkout', $this->shippingForm())->assertOk()
            ->assertJsonPath('payment_timeout', 900);
        $order = Order::firstOrFail();
        $this->assertSame(128875.0, $order->subtotal);   // 115000 + 13800 + 75
        $this->assertEqualsWithDelta(15, now()->diffInMinutes($order->price_locked_until), 1);
    }

    public function test_a_price_on_request_piece_cannot_be_added_to_the_cart(): void
    {
        config(['clavira.pricing.engine' => true]);
        $this->ibjaRate();
        $piece = $this->hemviraPiece(['net_weight_g' => null]);

        $this->postJson('/api/cart', ['product_id' => $piece->id])->assertStatus(422);
    }

    public function test_an_uncleared_range_name_never_reaches_the_storefront(): void
    {
        // Since 24 Dec Rajvira and Navira are shown; a range switched off in Admin must still stay hidden.
        \Illuminate\Support\Facades\Storage::fake();
        \App\Support\Ranges::setVisibility(['rajvira' => false, 'navira' => false]);
        $piece = $this->hemviraPiece(['range' => 'rajvira']);
        $this->getJson('/api/products/'.$piece->slug)->assertOk()->assertJsonPath('product.range', null);

        $piece->update(['range' => 'hemvira']);
        $this->getJson('/api/products/'.$piece->slug)->assertOk()->assertJsonPath('product.range', 'hemvira');
    }

    public function test_price_compare_lists_old_and_new_for_every_product(): void
    {
        $this->ibjaRate();
        $this->hemviraPiece();
        $this->hemviraPiece(['product_code' => 'X-1', 'net_weight_g' => null]);
        $csv = storage_path('framework/testing-price-compare.csv');

        $this->artisan('clavira:price-compare', ['--csv' => $csv])->assertSuccessful();

        $text = file_get_contents($csv);
        @unlink($csv);
        $this->assertStringContainsString('128293', $text);
        $this->assertStringContainsString('Price on request', $text);
    }
}
