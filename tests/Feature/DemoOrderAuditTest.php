<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * clavira:demo-audit is the thing someone will run against the LIVE database to
 * size up the demo-checkout backlog, so the one behaviour worth pinning is that
 * it tells demo orders and genuine ones apart. Getting that wrong either hides
 * the problem or accuses real revenue of being fake.
 */
class DemoOrderAuditTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    public function test_a_database_of_genuine_orders_reports_nothing_to_clean_up(): void
    {
        $order = $this->makePaidOrder();
        $order->payments()->update(['gateway' => 'razorpay']);

        $this->artisan('clavira:demo-audit')
            ->expectsOutputToContain('No demo orders in this database')
            ->assertSuccessful();
    }

    public function test_demo_orders_are_counted_and_genuine_revenue_is_left_alone(): void
    {
        // makePaidOrder() writes its payment with gateway 'stub', which is
        // exactly what the disabled gateway produces — so it IS the demo case.
        $this->makePaidOrder();

        $genuine = $this->makePaidOrder();
        $genuine->payments()->update(['gateway' => 'razorpay']);

        $this->artisan('clavira:demo-audit')
            ->expectsOutputToContain('Orders with a demo (stub) payment: 1')
            ->assertSuccessful();
    }

    public function test_an_invoice_issued_against_a_demo_order_is_named(): void
    {
        $demo = $this->makePaidOrder();

        Invoice::create([
            'order_id' => $demo->id,
            'invoice_no' => 'CLV-INV-2627-000007',
            'fiscal_year' => '2627',
            'sequence' => 7,
            'issued_at' => now(),
        ]);

        $this->artisan('clavira:demo-audit')
            ->expectsOutputToContain('CLV-INV-2627-000007')
            ->assertSuccessful();
    }

    public function test_an_uninvoiced_demo_order_is_flagged_as_still_exposed(): void
    {
        $this->makePaidOrder(); // 'paid', so invoiceable, with no invoice yet

        $this->artisan('clavira:demo-audit')
            ->expectsOutputToContain('remain in an invoiceable status with no invoice yet')
            ->assertSuccessful();
    }
}
