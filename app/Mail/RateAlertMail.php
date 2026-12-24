<?php

namespace App\Mail;

use App\Models\GoldRate;
use App\Models\RateAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class RateAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RateAlert $alert,
        public GoldRate $rate,
        public float $perGram,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Gold {$this->alert->karat}K has reached your target");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rate-alert', with: [
            'stopUrl' => \App\Support\Unsubscribe::url((string) $this->alert->email),
            'rateDate' => ($this->rate->rate_date ?? $this->rate->effective_at)?->format('j M Y'),
        ]);
    }

    /** Lets mail apps show their own unsubscribe button. */
    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.\App\Support\Unsubscribe::url((string) $this->alert->email).'>']);
    }
}
