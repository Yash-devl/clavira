<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * "Check delivery" (Website details, Kalyan product cards). Clavira ships with
 * BVC Logistics (Vikash, 24 Dec 2026). BVC has no public pincode lookup: staff
 * export the serviceable pincodes from their BVC Universe account and upload
 * them in Admin > Settings. Until a list is uploaded the check stays hidden, so
 * a shopper is never told a date nobody has confirmed.
 */
class DeliveryController extends Controller
{
    private const FILE = 'delivery/bvc-pincodes.json';

    /** Dispatch time from the shipping policy (3-5 days; made to order 3-5 weeks), in working days. */
    private const DISPATCH = ['in_stock' => [3, 5], 'made_to_order' => [18, 30]];

    public static function data(): ?array
    {
        return Storage::exists(self::FILE) ? json_decode(Storage::get(self::FILE), true) : null;
    }

    public function check(Request $request): JsonResponse
    {
        $data = self::data();
        if (! $data) {
            return response()->json(['available' => false]);
        }

        $pin = preg_replace('/\D/', '', (string) $request->query('pincode'));
        if ($pin === '') {
            return response()->json(['available' => true]); // the widget's "is it on?" probe
        }
        if (strlen($pin) !== 6) {
            return response()->json(['available' => true, 'message' => 'Please enter a 6-digit pincode.'], 422);
        }

        $transit = $data['pins'][$pin] ?? null;
        if ($transit === null) {
            return response()->json(['available' => true, 'serviceable' => false]);
        }

        $product = $request->query('product') ? Product::where('slug', $request->query('product'))->first() : null;
        $dispatch = self::DISPATCH[$product?->stock_status === 'in_stock' ? 'in_stock' : 'made_to_order'];
        $transit = max(1, (int) $transit);
        $from = self::addWorkingDays($dispatch[0] + $transit);
        $to = self::addWorkingDays($dispatch[1] + $transit);

        return response()->json([
            'available' => true,
            'serviceable' => true,
            'pincode' => $pin,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'made_to_order' => $dispatch === self::DISPATCH['made_to_order'],
        ]);
    }

    /** Working days skip Sundays (couriers and the workshop don't run). */
    private static function addWorkingDays(int $days): CarbonImmutable
    {
        $d = CarbonImmutable::today();
        while ($days > 0) {
            $d = $d->addDay();
            if (! $d->isSunday()) {
                $days--;
            }
        }

        return $d;
    }

    /** Admin: what is loaded now. */
    public function show(): JsonResponse
    {
        $data = self::data();

        return response()->json([
            'updated_at' => $data['updated_at'] ?? null,
            'count' => count($data['pins'] ?? []),
            'default_days' => $data['default_days'] ?? 3,
        ]);
    }

    /**
     * Admin: upload BVC's serviceable pincodes as CSV. The first column is the
     * pincode; an optional second column is transit days for that pincode
     * (BVC's 24h zones = 1, 48h = 2). Blank days use the default.
     */
    public function upload(Request $request): JsonResponse
    {
        $d = $request->validate([
            'file' => 'required|file|max:5120|mimes:csv,txt',
            'default_days' => 'required|integer|min:1|max:30',
        ]);

        $pins = [];
        $fh = fopen($d['file']->getRealPath(), 'r');
        while (($row = fgetcsv($fh)) !== false) {
            $pin = preg_replace('/\D/', '', (string) ($row[0] ?? ''));
            if (strlen($pin) !== 6) {
                continue; // header rows and blanks
            }
            $days = isset($row[1]) && is_numeric(trim($row[1])) ? (int) trim($row[1]) : (int) $d['default_days'];
            $pins[$pin] = max(1, min(30, $days));
        }
        fclose($fh);

        if (! $pins) {
            return response()->json(['message' => 'No 6-digit pincodes found in the first column.'], 422);
        }

        Storage::put(self::FILE, json_encode([
            'courier' => 'BVC Logistics',
            'updated_at' => now()->toIso8601String(),
            'default_days' => (int) $d['default_days'],
            'pins' => $pins,
        ]));

        return response()->json(['count' => count($pins)]);
    }

    /** Admin: switch the check off again. */
    public function clear(): JsonResponse
    {
        Storage::delete(self::FILE);

        return response()->json(['ok' => true]);
    }
}
