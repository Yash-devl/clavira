<?php

namespace App\Support;

/**
 * Clavira's phone and WhatsApp numbers, or null while they are still the
 * all-zeros placeholders in config/clavira.php. A customer must never be
 * given a number that doesn't ring.
 */
class Contact
{
    public static function phone(): ?string
    {
        return self::real(config('clavira.phone'));
    }

    public static function whatsapp(): ?string
    {
        return self::real(config('clavira.whatsapp'));
    }

    private static function real(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits === '' || preg_match('/0{9}$/', $digits) ? null : $value;
    }
}
