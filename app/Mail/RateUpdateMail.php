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

class RateUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RateAlert $alert,
        public GoldRate $rate,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Gold rate update for ".($this->rate->rate_date ?? $this->rate->effective_at)?->format('j M'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rate-update', with: [
            'stopUrl' => \App\Support\Unsubscribe::url((string) $this->alert->email),
        ]);
    }

    /** Lets mail apps show their own unsubscribe button. */
    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.\App\Support\Unsubscribe::url((string) $this->alert->email).'>']);
    }
}
