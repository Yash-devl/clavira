<?php

namespace App\Services;

use App\Mail\RateAlertMail;
use App\Models\GoldRate;
use App\Models\RateAlert;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends gold-rate alerts (website plan task 19). Runs whenever a rate is
 * published and once a day. An alert fires once, when a rate published AFTER
 * it was set is at or below its target, then switches itself off.
 *
 * Email only for now: WhatsApp alerts are stored with consent but wait for a
 * WhatsApp Business API account (config clavira.alerts.whatsapp).
 */
class RateAlertService
{
    public function run(?GoldRate $rate = null): int
    {
        $rate ??= GoldRate::latest_rate();
        if (! $rate) {
            return 0;
        }

        $sent = 0;
        $alerts = RateAlert::where('active', true)
            ->where('channel', 'email')
            ->where('created_at', '<', $rate->effective_at ?? now())
            ->get();

        foreach ($alerts as $alert) {
            $now = $rate->perGram((int) $alert->karat);
            if (! $now || $now > $alert->target_rate || ! $alert->email) {
                continue;
            }

            try {
                Mail::to($alert->email)->send(new RateAlertMail($alert, $rate, $now));
            } catch (\Throwable $e) {
                Log::warning('Rate alert mail failed', ['alert' => $alert->id, 'error' => $e->getMessage()]);

                continue;
            }

            $alert->update(['active' => false, 'triggered_at' => now(), 'triggered_rate' => $now]);
            $sent++;
        }

        return $sent;
    }
}
