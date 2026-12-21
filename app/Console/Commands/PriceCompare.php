<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Console\Command;

/**
 * Old fixed price vs the pricing engine's price, for every active product.
 *
 * Website plan, step 2: "Show Vikash the old and new price of every product
 * before switching." Run this, share the CSV, and only then set
 * PRICING_ENGINE=true. Works whether the engine is on or off.
 */
class PriceCompare extends Command
{
    protected $signature = 'clavira:price-compare
                            {--csv= : Write the comparison to this path (default storage/app/price-compare.csv)}';

    protected $description = 'Compare every product\'s current fixed price with the pricing engine\'s price';

    public function handle(PricingService $pricing): int
    {
        $rows = Product::with('category')->where('active', true)->orderBy('category_id')->orderBy('name')->get()
            ->map(function (Product $p) use ($pricing) {
                $quote = $pricing->quote($p, null, 'IN');
                $old = $pricing->legacyPrice($p);
                $new = $quote['on_request'] ? null : $quote['subtotal'];

                return [
                    'code' => $p->product_code ?? '',
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'category' => $p->category?->name,
                    'range' => $p->range ?? '',
                    'purity' => $p->default_purity,
                    'net_weight_g' => $p->net_weight_g ?? '',
                    'old_price' => round($old),
                    'new_price' => $new ?? 'Price on request',
                    'change_pct' => $new !== null && $old > 0 ? round(($new - $old) / $old * 100, 1) : '',
                    'note' => $quote['reason'] ?? '',
                ];
            });

        $path = $this->option('csv') ?: storage_path('app/price-compare.csv');
        $fh = fopen($path, 'w');
        fputcsv($fh, array_keys($rows->first() ?? ['code' => '']));
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);

        $this->table(['Code / SKU', 'Name', 'Old (excl. GST)', 'New (excl. GST)', 'Change', 'Note'],
            $rows->map(fn ($r) => [
                $r['code'] ?: $r['sku'], $r['name'], $r['old_price'], $r['new_price'],
                $r['change_pct'] === '' ? '' : $r['change_pct'].'%', $r['note'],
            ])->all());

        $priced = $rows->filter(fn ($r) => is_numeric($r['new_price']))->count();
        $this->info("{$priced} of {$rows->count()} products have an engine price. CSV: {$path}");

        return self::SUCCESS;
    }
}
