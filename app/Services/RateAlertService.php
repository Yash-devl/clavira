<?php

namespace App\Services;

use App\Mail\OfferMail;
use App\Mail\RateAlertMail;
use App\Mail\RateUpdateMail;
use App\Models\Offer;
use App\Models\GoldRate;
use App\Models\RateAlert;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Sends gold-rate alerts (website plan task 19). Runs whenever a rate is
 * published and once a day. An alert fires once, when a rate published AFTER
 * it was set is at or below its target, then switches itself off.
 *
 * Handwritten point 22 has three kinds: the same-rate alert (run), the
 * regular rate update (weekly) and the discount reminder (offer). The last
 * two are separate opt-ins, off by default.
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

    /**
     * Regular update: the day's rates to everyone who ticked "weekly gold-rate
     * update", at most once in 7 days. Called when staff publish a rate (the
     * server has no working cron yet) and by the weekly schedule.
     */
    public function weekly(?GoldRate $rate = null, bool $force = false): int
    {
        $rate ??= GoldRate::latest_rate();
        $last = Storage::get('alerts/weekly-sent-at');
        if (! $rate || (! $force && $last && now()->diffInDays($last, true) < 7)) {
            return 0;
        }

        $sent = $this->toEach(RateAlert::where('weekly_updates', true), fn ($a) => new RateUpdateMail($a, $rate));
        Storage::put('alerts/weekly-sent-at', now()->toIso8601String());

        return $sent;
    }

    /**
     * Discount reminder: one email per subscriber for an offer staff choose
     * to announce. An offer is announced once only.
     *
     * @return int|null null when this offer was already announced
     */
    public function offer(Offer $offer): ?int
    {
        $key = 'alerts/offer-'.$offer->id.'-sent-at';
        if (Storage::exists($key)) {
            return null;
        }

        $sent = $this->toEach(RateAlert::where('offers', true), fn ($a) => new OfferMail($a, $offer));
        Storage::put($key, now()->toIso8601String());

        return $sent;
    }

    public function offerAnnouncedAt(Offer $offer): ?string
    {
        return Storage::get('alerts/offer-'.$offer->id.'-sent-at');
    }

    /** One message per email address, using that person's latest sign-up. */
    private function toEach($query, callable $mail): int
    {
        $sent = 0;
        $people = $query->where('channel', 'email')->whereNotNull('email')
            ->orderByDesc('id')->get()->unique(fn ($a) => mb_strtolower($a->email));

        foreach ($people as $alert) {
            try {
                Mail::to($alert->email)->send($mail($alert));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Rate subscriber mail failed', ['alert' => $alert->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }
}
