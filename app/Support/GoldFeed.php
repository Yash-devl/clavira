<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Where the daily gold rate comes from, editable in Admin > Settings so the
 * owners can switch the feed on without editing the server .env. Kept in
 * storage (server only, never git). The API key is stored encrypted with
 * APP_KEY and never sent back to the browser.
 *
 * Saved settings win over the .env (GOLD_RATE_AUTO_FETCH, GOLD_RATE_SOURCE_URL,
 * GOLD_RATE_API_KEY). The last fetch attempt is recorded so staff can see in
 * Admin whether the 2:00 am IST run happened and what it did.
 */
class GoldFeed
{
    public const FILE = 'settings/gold-feed.json';

    public const STATUS_FILE = 'settings/gold-feed-status.json';

    /** The daily run: 2:00 am India time (Vikash, 28 Dec 2026). */
    public const TIMEZONE = 'Asia/Kolkata';

    public const RUN_AT = '02:00';

    private static function saved(): array
    {
        return Storage::exists(self::FILE) ? (json_decode(Storage::get(self::FILE), true) ?: []) : [];
    }

    public static function enabled(): bool
    {
        $saved = self::saved();

        return array_key_exists('enabled', $saved)
            ? (bool) $saved['enabled']
            : (bool) config('clavira.gold_rate.auto_fetch', false);
    }

    public static function url(): string
    {
        $url = trim((string) (self::saved()['url'] ?? ''));

        return $url !== '' ? $url : trim((string) config('clavira.gold_rate.source_url', ''));
    }

    public static function apiKey(): string
    {
        $enc = self::saved()['api_key'] ?? null;
        if ($enc) {
            try {
                return (string) Crypt::decryptString($enc);
            } catch (\Throwable) {
                return '';
            }
        }

        return trim((string) config('clavira.gold_rate.api_key', ''));
    }

    /**
     * The address actually requested: the key goes in place of {key}, or is
     * added as api_key=… (the metals.dev convention) when there is no {key}.
     */
    public static function requestUrl(): string
    {
        $url = self::url();
        $key = self::apiKey();

        if ($url === '' || $key === '') {
            return $url;
        }

        if (str_contains($url, '{key}')) {
            return str_replace('{key}', rawurlencode($key), $url);
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'api_key='.rawurlencode($key);
    }

    /** Save from Admin. A null/empty api_key keeps the stored one; clear_key removes it. */
    public static function save(bool $enabled, ?string $url, ?string $apiKey, bool $clearKey = false): void
    {
        $saved = self::saved();
        $saved['enabled'] = $enabled;
        $saved['url'] = trim((string) $url);

        if ($clearKey) {
            unset($saved['api_key']);
        } elseif (trim((string) $apiKey) !== '') {
            $saved['api_key'] = Crypt::encryptString(trim($apiKey));
        }

        Storage::put(self::FILE, json_encode($saved));
    }

    public static function hasKey(): bool
    {
        return self::apiKey() !== '';
    }

    /** Record the outcome of a fetch attempt (published / rejected / failed). */
    public static function record(string $outcome, string $detail, ?float $rate24k = null): void
    {
        Storage::put(self::STATUS_FILE, json_encode([
            'at' => now()->toIso8601String(),
            'outcome' => $outcome,
            'detail' => $detail,
            'rate_24k' => $rate24k,
        ]));
    }

    public static function lastAttempt(): ?array
    {
        return Storage::exists(self::STATUS_FILE) ? (json_decode(Storage::get(self::STATUS_FILE), true) ?: null) : null;
    }

    /**
     * The start of the current rate day: the most recent 2:00 am IST. A rate
     * published (fetched or entered by staff) after this is today's rate.
     */
    public static function dayStart(): \Illuminate\Support\Carbon
    {
        $now = now(self::TIMEZONE);
        [$h, $m] = array_map('intval', explode(':', self::RUN_AT));
        $start = $now->copy()->setTime($h, $m);

        return ($now->lt($start) ? $start->subDay() : $start)->utc();
    }
}
