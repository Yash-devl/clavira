<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class RefundCancelTest extends TestCase
{
    use BuildsShop, RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs($this->makeAdmin());
    }

    public function test_customers_cannot_touch_refund_endpoints(): void
    {
        $order = $this->makePaidOrder();

        $this->actingAs($this->makeCustomer());
        $this->postJson("/api/admin/orders/{$order->id}/refund", ['amount' => 1])->assertForbidden();
        $this->postJson("/api/admin/orders/{$order->id}/cancel")->assertForbidden();
    }

    public function test_partial_then_full_refund_flips_payment_and_order(): void
    {
        $this->actingAsAdmin();
        $order = $this->makePaidOrder();

        $this->postJson("/api/admin/orders/{$order->id}/refund", ['amount' => 30000, 'reason' => 'Earrings returned'])
            ->assertOk()
            ->assertJsonPath('refunded_total', 30000)
            ->assertJsonPath('order.status', 'paid');

        // Over-refund of the remainder is refused.
        $this->postJson("/api/admin/orders/{$order->id}/refund", ['amount' => 90000])
            ->assertUnprocessable();

        // Refund the true remainder.
        $this->postJson("/api/admin/orders/{$order->id}/refund", ['amount' => 73000])
            ->assertOk()
            ->assertJsonPath('order.status', 'refunded')
            ->assertJsonPath('refundable', 0);

        $this->assertSame('refunded', Payment::firstOrFail()->status);
        $this->assertSame(2, Refund::count());

        // Nothing further to refund.
        $this->postJson("/api/admin/orders/{$order->id}/refund", ['amount' => 1])
            ->assertUnprocessable();
    }

    public function test_cancelling_a_paid_order_refunds_in_full(): void
    {
        $this->actingAsAdmin();
        $order = $this->makePaidOrder();

        $this->postJson("/api/admin/orders/{$order->id}/cancel", ['reason' => 'Out of stock'])
            ->assertOk()
            ->assertJsonPath('order.status', 'cancelled');

        $this->assertSame(103000.0, $order->fresh()->refundedTotal());
        $this->assertSame('refunded', Payment::firstOrFail()->status);
    }

    public function test_shipped_orders_cannot_be_cancelled(): void
    {
        $this->actingAsAdmin();
        $order = $this->makePaidOrder(overrides: ['status' => 'shipped']);

        $this->postJson("/api/admin/orders/{$order->id}/cancel")->assertUnprocessable();
        $this->assertSame('shipped', $order->fresh()->status);
    }

    public function test_a_failed_refund_releases_the_balance_for_retry(): void
    {
        $this->actingAsAdmin();
        $order = $this->makePaidOrder();

        Refund::create([
            'order_id' => $order->id,
            'payment_id' => Payment::firstOrFail()->id,
            'amount' => 103000, 'currency' => 'INR',
            'status' => 'failed', 'error' => 'simulated outage',
        ]);

        $this->assertSame(0.0, $order->fresh()->refundedTotal());

        $this->postJson("/api/admin/orders/{$order->id}/refund", ['amount' => 103000])
            ->assertOk()
            ->assertJsonPath('order.status', 'refunded');
    }

    /**
     * The signature is over the raw body, so the bytes we sign must be the
     * bytes that arrive — postJson() re-encodes and would not match.
     */
    private function sendWebhook(string $event, array $refundEntity, bool $validSignature = true)
    {
        config(['services.razorpay.webhook_secret' => 'whsec_test']);

        $body = json_encode([
            'event' => $event,
            'payload' => ['refund' => ['entity' => $refundEntity]],
        ]);

        return $this->call('POST', '/api/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSignature
                ? hash_hmac('sha256', $body, 'whsec_test')
                : 'wrong-signature',
        ], $body);
    }

    public function test_a_processed_refund_webhook_settles_the_refund(): void
    {
        $order = $this->makePaidOrder();
        $payment = Payment::firstOrFail();

        Refund::create([
            'order_id' => $order->id, 'payment_id' => $payment->id,
            'amount' => 103000, 'currency' => 'INR',
            'status' => 'pending', 'gateway_refund_id' => 'rfnd_SETTLED',
        ]);

        $this->sendWebhook('refund.processed', ['id' => 'rfnd_SETTLED', 'status' => 'processed'])
            ->assertOk();

        $this->assertSame('processed', Refund::firstOrFail()->status);
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    /**
     * The bug this guards: the webhook only handled payment.* events, so a
     * refund the gateway later rejected stayed 'pending' for ever. scopeCounted
     * counts pending refunds against the refundable balance, so that amount was
     * held hostage with no admin path to release it — and the order kept
     * claiming it had been refunded when nothing went back.
     */
    public function test_a_failed_refund_webhook_releases_the_balance_and_un_refunds_the_order(): void
    {
        $order = $this->makePaidOrder(null, ['status' => 'refunded']);
        $payment = Payment::firstOrFail();
        $payment->update(['status' => 'refunded']);

        Refund::create([
            'order_id' => $order->id, 'payment_id' => $payment->id,
            'amount' => 103000, 'currency' => 'INR',
            'status' => 'pending', 'gateway_refund_id' => 'rfnd_REJECTED',
        ]);

        // While it is pending the money is treated as gone.
        $this->assertSame(103000.0, $order->fresh()->refundedTotal());

        $this->sendWebhook('refund.failed', ['id' => 'rfnd_REJECTED', 'status' => 'failed'])
            ->assertOk();

        $this->assertSame('failed', Refund::firstOrFail()->status);
        $this->assertSame(0.0, $order->fresh()->refundedTotal());

        // Nothing was returned, so neither row may say otherwise any more.
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('captured', $payment->fresh()->status);
        $this->assertSame(103000.0, $payment->fresh()->refundableAmount());
    }

    public function test_a_refund_webhook_with_a_bad_signature_changes_nothing(): void
    {
        $order = $this->makePaidOrder();

        Refund::create([
            'order_id' => $order->id, 'payment_id' => Payment::firstOrFail()->id,
            'amount' => 103000, 'currency' => 'INR',
            'status' => 'pending', 'gateway_refund_id' => 'rfnd_FORGED',
        ]);

        $this->sendWebhook('refund.failed', ['id' => 'rfnd_FORGED'], validSignature: false)
            ->assertStatus(400);

        $this->assertSame('pending', Refund::firstOrFail()->status);
    }

    public function test_a_refund_webhook_for_an_unknown_id_is_ignored(): void
    {
        $this->makePaidOrder();

        $this->sendWebhook('refund.processed', ['id' => 'rfnd_NEVER_SEEN'])
            ->assertOk();

        $this->assertSame(0, Refund::count());
    }
}
