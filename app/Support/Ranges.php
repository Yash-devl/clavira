<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Clavira's brand ranges (config/clavira.php 'ranges'), with each range's
 * "show on the site" switch overridable in Admin > Settings (kept in storage,
 * no database change).
 */
class Ranges
{
    public const FILE = 'settings/ranges.json';

    public static function overrides(): array
    {
        return Storage::exists(self::FILE) ? (json_decode(Storage::get(self::FILE), true) ?: []) : [];
    }

    /** @return array<string, array> */
    public static function all(): array
    {
        $over = self::overrides();

        return collect(config('clavira.ranges', []))
            ->map(fn ($r, $slug) => array_key_exists($slug, $over) ? ['public' => (bool) $over[$slug]] + $r : $r)
            ->all();
    }

    public static function get(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    public static function isPublic(?string $slug): bool
    {
        return (bool) (self::get((string) $slug)['public'] ?? false);
    }

    public static function setVisibility(array $visible): void
    {
        $known = array_keys(config('clavira.ranges', []));
        Storage::put(self::FILE, json_encode(collect($visible)->only($known)->map(fn ($v) => (bool) $v)->all()));
    }
}
