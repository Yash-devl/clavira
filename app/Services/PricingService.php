<?php

namespace App\Services;

use App\Models\GoldRate;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Countries;

/**
 * The one calculation behind every price (website plan, step 2). The product
 * page, cart and checkout all call quote(), so they can never disagree.
 *
 *  1. Metal     = net metal weight × the day's rate for that purity (or silver)
 *  2. Making    = metal value × making % (product override, else range, else 12)
 *  3. Diamonds  = carats × per-carat rate (product's own, else the rate chart)
 *  4. Others    = other stones + rhodium + others + hallmarking + certificate
 *  5. Subtotal  = 1 to 4
 *  6. GST       = 3% of the subtotal, for orders in India
 *  7. Total     = subtotal + GST + courier
 *
 * Each line is rounded to the nearest rupee. Anything missing (no net weight,
 * no rate for the purity, diamonds without a rate) gives "Price on request":
 * the engine never guesses.
 */
class PricingService
{
    public function enabled(): bool
    {
        return (bool) config('clavira.pricing.engine', false);
    }

    /**
     * @return array{on_request: bool, reason: ?string, lines: array<int, array{key: string, label: string, amount: int, note: ?string}>,
     *               subtotal: ?int, gst: ?int, gst_rate: float, shipping: int, total: ?int, rate_date: ?string}
     */
    public function quote(Product $product, ?ProductVariant $variant = null, ?string $country = 'IN', ?GoldRate $rate = null, float $shipping = 0): array
    {
        $rate ??= GoldRate::latest_rate();
        $gstRate = Countries::taxRate($country ?? 'IN');
        $isSilver = $product->metal_type === 'silver';
        $purity = (int) ($variant?->purity ?: $product->default_purity);
        $weight = (float) $product->net_weight_g;

        $onRequest = fn (string $reason) => [
            'on_request' => true, 'reason' => $reason, 'lines' => [],
            'subtotal' => null, 'gst' => null, 'gst_rate' => $gstRate, 'shipping' => (int) round($shipping),
            'total' => null, 'rate_date' => $this->rateDate($rate),
        ];

        if ($weight <= 0) {
            return $onRequest('net weight not entered');
        }

        $perGram = $isSilver ? (float) $rate?->rate_silver : (float) $rate?->perGram($purity);
        if ($perGram <= 0) {
            return $onRequest($isSilver ? 'no silver rate' : "no {$purity}kt gold rate");
        }

        $lines = [];

        // 1. Metal
        $metal = (int) round($weight * $perGram);
        $lines[] = $this->line('metal', $isSilver ? 'Silver' : 'Gold', $metal,
            sprintf('%s g × ₹%s/g (%s)', $this->num($weight), number_format($perGram, 2), $isSilver ? 'silver 999' : "{$purity}kt"));

        // 2. Making
        $pct = $this->makingPct($product);
        $lines[] = $this->line('making', 'Making charges', (int) round($metal * $pct / 100), $this->num($pct).'% of metal value');

        // 3. Diamonds
        $carats = (float) $product->diamond_carats;
        if ($carats > 0) {
            $perCt = $this->diamondRate($product);
            if ($perCt === null) {
                return $onRequest('no diamond rate');
            }
            $lines[] = $this->line('diamonds', 'Diamonds', (int) round($carats * $perCt),
                sprintf('%s ct × ₹%s/ct', $this->num($carats), number_format($perCt)));
        }

        // 4. Other items, one line each so the customer sees every one.
        if ($product->other_stone_value > 0) {
            $lines[] = $this->line('stones', 'Other stones', (int) round($product->other_stone_value), $product->other_stone_type);
        }
        if ($product->rhodium_charge > 0) {
            $lines[] = $this->line('rhodium', 'Rhodium plating', (int) round($product->rhodium_charge));
        }
        if ($product->other_charge > 0) {
            $lines[] = $this->line('others', 'Others', (int) round($product->other_charge), $product->other_charge_note);
        }
        if ($product->bis_hallmarked) {
            $fee = (float) config('clavira.pricing.hallmark_fee.'.($isSilver ? 'silver' : 'gold'), 0);
            if ($fee > 0) {
                $lines[] = $this->line('hallmark', 'Hallmarking', (int) round($fee), 'BIS, 1 piece');
            }
        }
        if ($product->certificate_charge > 0) {
            $lines[] = $this->line('certificate', 'Diamond certificate', (int) round($product->certificate_charge));
        }

        // 5–7
        $subtotal = array_sum(array_column($lines, 'amount'));
        $gst = (int) round($subtotal * $gstRate);
        $ship = (int) round($shipping);

        return [
            'on_request' => false, 'reason' => null, 'lines' => $lines,
            'subtotal' => $subtotal, 'gst' => $gst, 'gst_rate' => $gstRate, 'shipping' => $ship,
            'total' => $subtotal + $gst + $ship, 'rate_date' => $this->rateDate($rate),
        ];
    }

    /**
     * The item value (excl. GST) a cart line should charge: the engine's
     * subtotal when the engine is on, else the old base_price + variant delta.
     * Null means "Price on request" — the item cannot be bought online.
     */
    public function unitPrice(Product $product, ?ProductVariant $variant = null): ?float
    {
        if (! $this->enabled()) {
            return (float) $product->base_price + (float) ($variant?->price_delta ?? 0);
        }

        $quote = $this->quote($product, $variant, 'IN');

        return $quote['on_request'] ? null : (float) $quote['subtotal'];
    }

    /**
     * Recalculate every line; save and report the ones that moved.
     *
     * @return array<int, array{old: float, new: ?float}> keyed by cart item id
     */
    public function repriceCart(\App\Models\Cart $cart): array
    {
        $changes = [];
        foreach ($cart->items as $item) {
            $now = $this->unitPrice($item->product, $item->variant);
            if ($now === null || abs($now - (float) $item->unit_price) >= 0.5) {
                $changes[$item->id] = ['old' => (float) $item->unit_price, 'new' => $now];
                if ($now !== null) {
                    $item->update(['unit_price' => $now]);
                }
            }
        }

        return $changes;
    }

    /** The old fixed price, for the before/after comparison. */
    public function legacyPrice(Product $product, ?ProductVariant $variant = null): float
    {
        return (float) $product->base_price + (float) ($variant?->price_delta ?? 0);
    }

    public function makingPct(Product $product): float
    {
        if ($product->making_pct !== null) {
            return (float) $product->making_pct;
        }

        $range = config('clavira.ranges.'.($product->range ?? ''));

        return (float) ($range['making_pct'] ?? config('clavira.pricing.default_making_pct', 12));
    }

    private function diamondRate(Product $product): ?float
    {
        if ($product->diamond_rate_per_ct > 0) {
            return (float) $product->diamond_rate_per_ct;
        }

        $chart = config('clavira.pricing.diamond_chart.'.$product->diamond_type, []);
        $key = trim(($product->diamond_colour ?? '').' '.($product->diamond_clarity ?? ''));
        $rate = $chart[$key] ?? null;

        return is_numeric($rate) && $rate > 0 ? (float) $rate : null;
    }

    private function line(string $key, string $label, int $amount, ?string $note = null): array
    {
        return ['key' => $key, 'label' => $label, 'amount' => $amount, 'note' => $note ?: null];
    }

    private function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }

    private function rateDate(?GoldRate $rate): ?string
    {
        return ($rate?->rate_date ?? $rate?->effective_at)?->toDateString();
    }
}
