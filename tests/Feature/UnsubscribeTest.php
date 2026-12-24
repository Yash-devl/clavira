<?php

namespace Tests\Feature;

use App\Mail\RateUpdateMail;
use App\Models\NewsletterSubscriber;
use App\Models\RateAlert;
use App\Support\Unsubscribe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Every marketing email carries a signed unsubscribe link that stops everything for that address. */
class UnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    private function alert(string $email): RateAlert
    {
        return RateAlert::create(['email' => $email, 'karat' => 22, 'target_rate' => 9000, 'consent_at' => now(),
            'weekly_updates' => true, 'offers' => true, 'active' => true, 'token' => Str::random(40)]);
    }

    public function test_signed_link_unsubscribes_newsletter_and_rate_messages(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'Shopper@Example.com', 'source' => 'interest:gift-cards'])->assertOk();
        $a = $this->alert('shopper@example.com');
        $b = $this->alert('other@example.com');

        $this->get('/unsubscribe')->assertOk();
        $this->postJson('/api/unsubscribe', ['e' => 'shopper@example.com', 's' => 'forged'])->assertStatus(422);
        parse_str(parse_url(Unsubscribe::url('Shopper@Example.com'), PHP_URL_QUERY), $q);
        $this->postJson('/api/unsubscribe', $q)->assertOk();

        $this->assertSame('unsubscribed', NewsletterSubscriber::first()->status);
        $this->assertFalse((bool) $a->fresh()->active);
        $this->assertFalse((bool) $a->fresh()->weekly_updates);
        $this->assertTrue((bool) $b->fresh()->weekly_updates);
    }

    public function test_rate_and_offer_emails_carry_the_link_and_header(): void
    {
        $alert = $this->alert('shopper@example.com');
        $rate = \App\Models\GoldRate::create(['rate_24k' => 13000, 'rate_22k' => 11900, 'rate_18k' => 9750, 'rate_14k' => 7600, 'effective_at' => now(), 'source' => 'manual']);
        $mail = new RateUpdateMail($alert, $rate);
        $mail->assertSeeInHtml('Unsubscribe from all Clavira emails');
        $mail->assertSeeInHtml(e(Unsubscribe::url('shopper@example.com')), false);
        $this->assertStringStartsWith('<'.url('/unsubscribe'), $mail->headers()->text['List-Unsubscribe']);
    }
}
