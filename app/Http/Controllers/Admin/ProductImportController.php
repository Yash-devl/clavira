<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk product upload from the owners' sheet, saved as CSV (website plan task 8).
 *
 * Rows are matched on product_code: an existing code updates that product,
 * a new code creates one. New products are created NOT live, so staff
 * approve each price and photo before a customer sees it (task 11).
 * `preview` checks every row and changes nothing; `commit` writes them all
 * or none.
 */
class ProductImportController extends Controller
{
    /** Columns in the template, in order. Blank cells mean "not entered". */
    public const COLUMNS = [
        'product_code', 'name', 'category', 'range', 'gender', 'occasion', 'description',
        'metal_type', 'default_purity', 'default_metal', 'gross_weight_g', 'net_weight_g',
        'diamond_type', 'diamond_shape', 'diamond_colour', 'diamond_clarity', 'diamond_count',
        'diamond_carats', 'diamond_fancy_colour', 'diamond_rate_per_ct', 'certificate_no',
        'other_stone_type', 'other_stone_weight', 'other_stone_value',
        'making_pct', 'rhodium_charge', 'certificate_charge', 'other_charge', 'other_charge_note',
        'base_price',
    ];

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);
            fputcsv($out, [
                'BG-PLN-KDA-22Y-0001', 'Example Hemvira Kada', 'bangles', 'hemvira', 'women', 'Daily wear',
                'Plain 22kt gold kada', 'gold', '22', 'yellow', '10.2', '10', 'none', '', '', '', '', '', '', '', '',
                '', '', '', '', '', '', '', '', '',
            ]);
            fclose($out);
        }, 'clavira-products-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json($this->check($request));
    }

    public function commit(Request $request): JsonResponse
    {
        $result = $this->check($request);

        if ($result['errors'] > 0) {
            return response()->json($result + ['message' => 'Fix the rows marked with errors; nothing was saved.'], 422);
        }

        DB::transaction(function () use (&$result) {
            foreach ($result['rows'] as &$row) {
                $data = $row['data'];
                $product = Product::where('product_code', $data['product_code'])->first();

                if ($product) {
                    $product->update($data);
                    $row['action'] = 'updated';
                } else {
                    $product = Product::create($data + [
                        'slug' => $this->uniqueSlug($data['name']),
                        'sku' => $data['product_code'],
                        'base_price' => $data['base_price'] ?? 0,
                        'active' => false,
                    ]);
                    $this->defaultVariant($product);
                    $row['action'] = 'created';
                }
                $row['id'] = $product->id;
            }
        });

        return response()->json($result);
    }

    /** Parse and validate every row. Returns rows with their data or errors. */
    private function check(Request $request): array
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:4096']);

        $fh = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => Str::snake(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), fgetcsv($fh) ?: []);

        $missing = array_diff(['product_code', 'name', 'category'], $header);
        if ($missing) {
            fclose($fh);

            return ['rows' => [], 'errors' => 1, 'message' => 'Missing columns: '.implode(', ', $missing)];
        }

        $categories = Category::all();
        $rows = [];
        $seen = [];
        $line = 1;

        while (($cells = fgetcsv($fh)) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            $raw = [];
            foreach ($header as $i => $col) {
                if (in_array($col, self::COLUMNS, true)) {
                    $value = trim((string) ($cells[$i] ?? ''));
                    $raw[$col] = $value === '' ? null : $value;
                }
            }
            $raw['product_code'] = isset($raw['product_code']) ? strtoupper($raw['product_code']) : null;

            $category = $categories->first(fn ($c) => in_array(mb_strtolower((string) ($raw['category'] ?? '')), [$c->slug, mb_strtolower($c->name)], true));

            $v = Validator::make($raw, [
                'product_code' => ['required', 'max:40', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/'],
                'name' => 'required|max:190',
                'category' => 'required',
                'range' => ['nullable', 'in:'.implode(',', array_keys(config('clavira.ranges', [])))],
                'gender' => 'nullable|in:women,men,unisex,kids',
                'metal_type' => 'nullable|in:gold,silver',
                'default_purity' => 'nullable|in:14,18,22,24',
                'default_metal' => 'nullable|in:yellow,white,rose',
                'diamond_type' => 'nullable|in:lab_grown,natural,polki,none',
                'diamond_count' => 'nullable|integer|min:0',
                'gross_weight_g' => 'nullable|numeric|min:0', 'net_weight_g' => 'nullable|numeric|min:0',
                'diamond_carats' => 'nullable|numeric|min:0', 'diamond_rate_per_ct' => 'nullable|numeric|min:0',
                'other_stone_weight' => 'nullable|numeric|min:0', 'other_stone_value' => 'nullable|numeric|min:0',
                'making_pct' => 'nullable|numeric|min:0|max:100', 'rhodium_charge' => 'nullable|numeric|min:0',
                'certificate_charge' => 'nullable|numeric|min:0', 'other_charge' => 'nullable|numeric|min:0',
                'base_price' => 'nullable|numeric|min:0',
            ]);

            $errors = $v->errors()->all();
            if (! $category && ! empty($raw['category'])) {
                $errors[] = "Unknown category \"{$raw['category']}\".";
            }
            if ($raw['product_code'] && isset($seen[$raw['product_code']])) {
                $errors[] = "Code {$raw['product_code']} repeats line {$seen[$raw['product_code']]}.";
            }
            $seen[$raw['product_code']] ??= $line;

            $data = collect($raw)->except(['category', 'certificate_no'])->all();
            $data['category_id'] = $category?->id;
            // Only columns the sheet actually fills are written; a blank never
            // wipes a value staff entered by hand.
            $data = array_filter($data, fn ($v) => $v !== null);

            $rows[] = [
                'line' => $line,
                'product_code' => $raw['product_code'],
                'name' => $raw['name'] ?? null,
                'exists' => $raw['product_code'] ? Product::where('product_code', $raw['product_code'])->exists() : false,
                'errors' => $errors,
                'data' => $data,
            ];
        }
        fclose($fh);

        return [
            'rows' => $rows,
            'errors' => collect($rows)->sum(fn ($r) => count($r['errors']) > 0 ? 1 : 0),
            'creates' => collect($rows)->where('exists', false)->count(),
            'updates' => collect($rows)->where('exists', true)->count(),
        ];
    }

    /** One variant for the product's own metal, purity and diamond type. */
    private function defaultVariant(Product $product): void
    {
        ProductVariant::create([
            'product_id' => $product->id,
            'metal' => $product->default_metal ?? 'yellow',
            'purity' => $product->default_purity ?? 18,
            'diamond_type' => $product->diamond_type ?? 'none',
            'price_delta' => 0,
            'sku' => $product->product_code,
            'active' => true,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $n = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$n);
        }

        return $slug;
    }
}
