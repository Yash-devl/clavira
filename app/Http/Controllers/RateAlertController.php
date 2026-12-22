<?php

namespace App\Http\Controllers;

use App\Models\GoldRate;
use App\Models\RateAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Gold-rate reminder (website plan task 19): the customer picks 22K or 24K
 * and a target, consents to a channel, and gets ONE message when the rate
 * reaches or falls below it. Weekly updates and offers are separate
 * choices, off by default.
 */
class RateAlertController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'channel' => 'required|in:email,whatsapp',
            'email' => 'required_if:channel,email|nullable|email|max:190',
            'phone' => 'required_if:channel,whatsapp|nullable|string|max:30',
            'karat' => 'required|in:22,24',
            'target_rate' => 'required|numeric|min:1000|max:100000',
            'consent' => 'accepted',
            'weekly_updates' => 'boolean',
            'offers' => 'boolean',
        ]);

        $alert = RateAlert::create(collect($data)->except('consent')->all() + [
            'user_id' => $request->user()?->id,
            'consent_at' => now(),
            'token' => Str::random(40),
            'active' => true,
        ]);

        $current = GoldRate::latest_rate()?->perGram((int) $data['karat']);

        return response()->json([
            'ok' => true,
            'message' => $current && $current <= $alert->target_rate
                ? 'The rate is already at or below your target. We will still message you once, at the next published rate.'
                : 'Done. We will send you one message when the rate reaches your target.',
        ], 201);
    }

    /** One-click stop, linked from every alert message. */
    public function stop(string $token): JsonResponse
    {
        $alert = RateAlert::where('token', $token)->firstOrFail();
        $alert->update(['active' => false, 'weekly_updates' => false, 'offers' => false]);

        return response()->json(['ok' => true, 'message' => 'Your gold-rate alert is switched off.']);
    }
}
