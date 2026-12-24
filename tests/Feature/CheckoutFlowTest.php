<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private function shippingForm(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Customer', 'email' => 'buyer@example.com',
            'phone_country_code' => '+91', 'phone' => '9820011223',
            'line1' => '14 Test Road', 'city' => 'Mumbai', 'state' => 'Maharashtra',
            'postal_code' => '400001', 'country' => 'IN',
        ], $overrides);
    }

    public function test_guests_can_fill_a_cart_but_not_place_an_order(): void
    {
        $product = $this->makeProduct();

        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])
            ->assertOk();

        $this->postJson('/api/checkout', $this->shippingForm())->assertUnauthorized();
        $this->postJson('/api/checkout/confirm', ['gateway_order_id' => 'stub_x'])->assertUnauthorized();

        $this->assertSame(0, Order::count());
    }

    public function test_domestic_order_charges_gst_and_free_shipping(): void
    {
        $product = $this->makeProduct(['base_price' => 100000.00]);
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();

        $response = $this->postJson('/api/checkout', $this->shippingForm())->assertOk();

        $order = Order::firstOrFail();
        $this->assertSame($customer->id, $order->user_id); // no BVC rate set: nothing charged, quoted before dispatch
        $this->assertSame(100000.0, $order->subtotal);
        $this->assertSame(0.0, (float) $order->shipping);
        $this->assertSame(3000.0, $order->tax);            // 3% GST
        $this->assertSame(103000.0, $order->total);
        $response->assertJsonPath('amount', 10300000);      // paise
        $response->assertJsonPath('demo_mode', true);
    }

    public function test_export_order_is_zero_rated_and_pays_flat_shipping(): void
    {
        config(['countries.list.AE.shipping' => 4500]); // a BVC rate set via SHIPPING_AE
        $product = $this->makeProduct(['base_price' => 195000.00]);
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();

        $this->postJson('/api/checkout', $this->shippingForm([
            'country' => 'AE', 'city' => 'Dubai', 'state' => 'Dubai', 'phone_country_code' => '+971',
        ]))->assertOk()->assertJsonPath('amount', 19950000); // (195000 + 4500) * 100, no GST

        $order = Order::firstOrFail();
        $this->assertSame(0.0, (float) $order->tax);
        $this->assertSame(4500.0, (float) $order->shipping);
        $this->assertSame('AE', $order->shipping_address['country']);
    }

    public function test_unsupported_country_is_rejected(): void
    {
        $product = $this->makeProduct();
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();

        $this->postJson('/api/checkout', $this->shippingForm(['country' => 'ZZ']))
            ->assertUnprocessable();
    }

    /**
     * Demo mode collects nothing, so nothing downstream may be told it did.
     *
     * This test previously asserted 'paid' — it was codifying the bug. On live,
     * demo checkout marked orders paid for zero rupees, which inflated the
     * dashboard's revenue figure, granted verified-purchase review rights, and
     * let the customer download a GST-numbered TAX INVOICE that permanently
     * consumed a number from the CLV-INV series.
     */
    public function test_a_demo_checkout_never_claims_the_order_was_paid(): void
    {
        Mail::fake();

        $product = $this->makeProduct();
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();
        $place = $this->postJson('/api/checkout', $this->shippingForm())->assertOk();

        $this->postJson('/api/checkout/confirm', ['gateway_order_id' => $place->json('gateway_order_id')])
            ->assertOk()
            ->assertJsonPath('status', 'pending');

        $order = Order::firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame('demo', Payment::firstOrFail()->status);

        // Not invoiceable: the whole point. A zero-rupee order must never burn
        // a number out of the fiscal-year invoice series.
        $this->assertFalse(app(\App\Services\InvoiceService::class)->invoiceable($order));

        // No confirmation, and crucially the single-send stamp is NOT burned,
        // so a real confirmation can still go out once payments go live.
        $this->assertNull($order->confirmation_email_sent_at);
        Mail::assertNothingSent();
    }

    /**
     * The real gateway path, with a genuine HMAC — previously untested, so
     * nothing proved that tightening the demo branch left live checkout intact.
     */
    public function test_a_real_payment_marks_paid_and_emails_exactly_once(): void
    {
        Mail::fake();

        config([
            'services.razorpay.enabled' => true,
            'services.razorpay.key_id' => 'rzp_test_keyid',
            'services.razorpay.key_secret' => 'rzp_test_secret',
        ]);
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_REAL123'], 200)]);

        $product = $this->makeProduct();
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();
        $this->postJson('/api/checkout', $this->shippingForm())->assertOk();

        $signature = hash_hmac('sha256', 'order_REAL123|pay_REAL999', 'rzp_test_secret');

        $this->postJson('/api/checkout/confirm', [
            'gateway_order_id' => 'order_REAL123',
            'payment_id' => 'pay_REAL999',
            'signature' => $signature,
        ])->assertOk()->assertJsonPath('status', 'paid');

        $order = Order::firstOrFail();
        $this->assertSame('paid', $order->status);
        $this->assertSame('captured', Payment::firstOrFail()->status);
        $this->assertNotNull($order->confirmation_email_sent_at);

        // The webhook path reaching the same order later must not re-send.
        app(OrderMailer::class)->sendConfirmation($order->fresh());

        Mail::assertSent(OrderPlacedMail::class, 1);
        // The confirmation goes to the address on the ORDER (the shipping
        // form), which may legitimately differ from the account email.
        Mail::assertSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail) => $mail->hasTo('buyer@example.com'));
    }

    public function test_a_settled_payment_cannot_be_downgraded_by_a_replay(): void
    {
        config([
            'services.razorpay.enabled' => true,
            'services.razorpay.key_id' => 'rzp_test_keyid',
            'services.razorpay.key_secret' => 'rzp_test_secret',
        ]);
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_REAL456'], 200)]);

        $product = $this->makeProduct();
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();
        $this->postJson('/api/checkout', $this->shippingForm())->assertOk();

        $this->postJson('/api/checkout/confirm', [
            'gateway_order_id' => 'order_REAL456',
            'payment_id' => 'pay_REAL456',
            'signature' => hash_hmac('sha256', 'order_REAL456|pay_REAL456', 'rzp_test_secret'),
        ])->assertOk();

        // Replaying with a junk signature used to flip both rows to 'failed'.
        $this->postJson('/api/checkout/confirm', [
            'gateway_order_id' => 'order_REAL456',
            'payment_id' => 'pay_REAL456',
            'signature' => 'not-the-real-signature',
        ])->assertOk()->assertJsonPath('status', 'paid');

        $this->assertSame('paid', Order::firstOrFail()->status);
        $this->assertSame('captured', Payment::firstOrFail()->status);
    }

    public function test_one_customer_cannot_confirm_another_customers_payment(): void
    {
        $product = $this->makeProduct();

        $victim = $this->makeCustomer(['email' => 'victim@example.com']);
        $this->actingAs($victim);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();
        $place = $this->postJson('/api/checkout', $this->shippingForm())->assertOk();
        $gatewayOrderId = $place->json('gateway_order_id');

        $attacker = $this->makeCustomer(['email' => 'attacker@example.com']);
        $this->actingAs($attacker);

        $this->postJson('/api/checkout/confirm', ['gateway_order_id' => $gatewayOrderId])
            ->assertNotFound();

        // The victim's order is untouched.
        $this->assertSame('pending', Order::firstOrFail()->status);
    }

    public function test_confirm_with_bad_stub_signature_fails_the_order(): void
    {
        $product = $this->makeProduct();
        $customer = $this->makeCustomer();

        $this->actingAs($customer);
        $this->postJson('/api/cart', ['product_id' => $product->id, 'qty' => 1])->assertOk();
        $this->postJson('/api/checkout', $this->shippingForm())->assertOk();

        // A gateway_order_id that exists but fails demo-mode verification is
        // impossible to fabricate via the API (stub ids always verify), so
        // exercise the branch through a forged payment row.
        $payment = Payment::firstOrFail();
        $payment->update(['gateway_order_id' => 'forged_'.$payment->id]);

        $this->postJson('/api/checkout/confirm', ['gateway_order_id' => $payment->fresh()->gateway_order_id])
            ->assertUnprocessable();

        $this->assertSame('failed', Order::firstOrFail()->status);
    }
}
