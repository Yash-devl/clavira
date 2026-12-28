<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GoldRate;
use App\Services\GoldRateService;
use App\Support\GoldFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin > Settings: the daily gold rate feed (2:00 am IST). The API key is
 * write-only: the browser only ever learns whether one is saved.
 */
class GoldFeedSettingsController extends Controller
{
    public function show(GoldRateService $service): JsonResponse
    {
        return response()->json([
            'enabled' => GoldFeed::enabled(),
            'url' => GoldFeed::licensedUrl(),
            'indicative' => GoldFeed::isIndicative(),
            'import_duty' => (float) config('clavira.gold_rate.import_duty'),
            'has_key' => GoldFeed::hasKey(),
            'active' => $service->autoFetchEnabled(),
            'run_at' => GoldFeed::RUN_AT.' IST',
            'last_attempt' => GoldFeed::lastAttempt(),
        ]);
    }

    public function update(Request $request, GoldRateService $service): JsonResponse
    {
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'url' => ['nullable', 'string', 'max:500', 'url:https', 'not_regex:/goldprice\.org/i'],
            'api_key' => 'nullable|string|max:300',
            'clear_key' => 'nullable|boolean',
        ], [
            'url.not_regex' => 'goldprice.org cannot be used: its rate runs about 13% below the Indian (IBJA) rate.',
        ]);

        GoldFeed::save((bool) $data['enabled'], $data['url'] ?? '', $data['api_key'] ?? null, (bool) ($data['clear_key'] ?? false));

        return $this->show($service);
    }

    /** "Fetch now": one normal run, with every safeguard (never forced). */
    public function run(GoldRateService $service): JsonResponse
    {
        if (! $service->autoFetchEnabled()) {
            return response()->json(['message' => 'Turn the feed on and save a feed address first.'], 422);
        }

        $rates = $service->fetchRates();
        $published = $rates ? $service->publishRates($rates) : null;

        return response()->json([
            'published' => $published !== null,
            'current' => GoldRate::latest_rate(),
        ] + json_decode($this->show($service)->getContent(), true));
    }
}
