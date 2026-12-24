<?php

namespace App\Support;

use App\Models\NewsletterSubscriber;
use App\Models\RateAlert;

/**
 * One unsubscribe link per email address, signed with the app key, so it needs
 * no database change and can't be guessed for someone else's address. Using it
 * stops every marketing message to that address: the Clavira Circle newsletter,
 * "notify me" lists, gold-rate alerts, weekly rate updates and offers.
 */
class Unsubscribe
{
    public static function url(string $email): string
    {
        $email = strtolower(trim($email));

        return url('/unsubscribe').'?'.http_build_query(['e' => $email, 's' => self::sign($email)]);
    }

    public static function valid(string $email, string $sig): bool
    {
        return hash_equals(self::sign(strtolower(trim($email))), $sig);
    }

    /** @return int how many records were switched off */
    public static function apply(string $email): int
    {
        $email = strtolower(trim($email));
        $n = NewsletterSubscriber::whereRaw('lower(email) = ?', [$email])->where('status', '!=', 'unsubscribed')->update(['status' => 'unsubscribed']);
        $n += RateAlert::whereRaw('lower(email) = ?', [$email])
            ->where(fn ($q) => $q->where('active', true)->orWhere('weekly_updates', true)->orWhere('offers', true))
            ->update(['active' => false, 'weekly_updates' => false, 'offers' => false]);

        return $n;
    }

    private static function sign(string $email): string
    {
        return substr(hash_hmac('sha256', 'unsubscribe|'.$email, (string) config('app.key')), 0, 32);
    }
}
