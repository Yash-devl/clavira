<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Clavira's contact details: phone, WhatsApp, email, social pages and store
 * address. Staff enter them in Admin > Settings (kept in storage, no database
 * change); the server .env / config/clavira.php values are the fallback.
 * A phone or WhatsApp still at the all-zeros placeholder counts as not set:
 * a customer must never be given a number that doesn't ring.
 */
class Contact
{
    public const FILE = 'settings/contact.json';

    public const KEYS = ['phone', 'whatsapp', 'email', 'instagram', 'facebook', 'youtube', 'x', 'linkedin', 'pinterest', 'store_address',
        'company_name', 'company_address', 'cin', 'grievance_officer', 'grievance_email'];

    /** The handover .env.example shipped this guessed handle; nobody confirmed it. */
    private const PLACEHOLDER_URLS = ['https://instagram.com/clavira'];

    /** Shipped as the handover default; Vikash asked to keep email blank until he confirms one. */
    private const PLACEHOLDER_EMAILS = ['care@clavira.in'];

    public static function saved(): array
    {
        return Storage::exists(self::FILE) ? (json_decode(Storage::get(self::FILE), true) ?: []) : [];
    }

    public static function save(array $values): void
    {
        Storage::put(self::FILE, json_encode(array_intersect_key($values, array_flip(self::KEYS))));
    }

    public static function get(string $key): ?string
    {
        $value = self::saved()[$key] ?? config("clavira.$key");

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public static function phone(): ?string
    {
        return self::real(self::get('phone'));
    }

    public static function whatsapp(): ?string
    {
        $value = self::real(self::get('whatsapp'));

        return $value === null ? null : preg_replace('/\D/', '', $value);
    }

    public static function email(): ?string
    {
        $saved = trim((string) (self::saved()['email'] ?? ''));
        if ($saved !== '') {
            return $saved; // entered by staff in Admin > Settings: always shown
        }
        $fallback = self::get('email');

        return $fallback && ! in_array(strtolower($fallback), self::PLACEHOLDER_EMAILS, true) ? $fallback : null;
    }

    /** @return array<string, string> label => https URL, only the ones set */
    public static function social(): array
    {
        return array_filter([
            'Instagram' => self::get('instagram'),
            'Facebook' => self::get('facebook'),
            'YouTube' => self::get('youtube'),
            'X' => self::get('x'),
            'LinkedIn' => self::get('linkedin'),
            'Pinterest' => self::get('pinterest'),
        ], fn ($url) => is_string($url) && str_starts_with($url, 'https://') && ! in_array(rtrim($url, '/'), self::PLACEHOLDER_URLS, true));
    }

    private static function real(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits === '' || preg_match('/0{9}$/', $digits) ? null : $value;
    }
}
