<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'subtotal' => 'float',
        'shipping' => 'float',
        'tax' => 'float',
        'total' => 'float',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'confirmation_email_sent_at' => 'datetime',
        'price_locked_until' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** Money actually returned (or in flight) against this order. */
    public function refundedTotal(): float
    {
        return round((float) $this->refunds()->counted()->sum('amount'), 2);
    }

    public static function nextOrderNo(): string
    {
        // lockForUpdate, or two checkouts committing at once read the same max,
        // build the same order_no, and the unique index rejects the second —
        // which reached the customer as a 500, with no order and a cart that
        // was never cleared. MySQL takes the lock; SQLite compiles it away, so
        // tests are unaffected.
        //
        // Only meaningful inside a transaction — CheckoutController::place()
        // wraps the create() this feeds. Outside one the lock is released at
        // once and buys nothing.
        //
        // ponytail: this serialises checkouts for the length of the insert,
        // which is free at this shop's volume. The upgrade, if it ever isn't,
        // is a dedicated sequence table like the one config/invoice.php
        // describes — that would also stop a deleted newest order handing its
        // number to the next one, which this still allows.
        $seq = (int) (static::lockForUpdate()->max('id') ?? 0) + 1;

        return sprintf('CLV-%s-%06d', date('Y'), $seq);
    }

    /**
     * Settle what this order and its payment say about money returned.
     *
     * Shared by the admin refund endpoints and the gateway webhook — the
     * webhook is the only thing that ever learns a refund was rejected after
     * the fact, so both have to agree on what the result means.
     */
    public function syncRefundedState(?Payment $payment = null): void
    {
        // Only a settled payment has a refund state worth tracking. Without the
        // status check a demo or failed payment would be relabelled 'refunded'
        // purely because refundableAmount() returns 0 for it.
        if ($payment && in_array($payment->fresh()->status, ['captured', 'refunded'], true)) {
            $payment->update([
                'status' => $payment->fresh()->refundableAmount() <= 0 ? 'refunded' : 'captured',
            ]);
        }

        if ($this->status === 'cancelled') {
            return;
        }

        $fullyRefunded = $this->refundedTotal() >= round($this->total, 2);

        if ($fullyRefunded && $this->status !== 'refunded') {
            $this->update(['status' => 'refunded']);

            return;
        }

        // Reversible on purpose: a refund the gateway later REJECTS releases its
        // amount again, and an order must not keep claiming money went back when
        // it did not.
        //
        // ponytail: reverts to 'paid' because 'refunded' erased whatever
        // fulfilment state preceded it, and there is no record of which. The
        // money is then truthful and the fulfilment status is not; an admin can
        // reset it, and the log line below tells them to. Storing the previous
        // status on the order is the fix if this ever happens twice.
        if (! $fullyRefunded && $this->status === 'refunded') {
            $this->update(['status' => 'paid']);

            Log::warning('Order un-refunded after a rejected refund', [
                'order_no' => $this->order_no,
                'refunded_total' => $this->refundedTotal(),
                'order_total' => $this->total,
                'note' => 'status reset to paid; re-set the fulfilment status by hand if it had shipped',
            ]);
        }
    }
}
