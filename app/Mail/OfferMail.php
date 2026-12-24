<?php

namespace App\Mail;

use App\Models\Offer;
use App\Models\RateAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class OfferMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RateAlert $alert,
        public Offer $offer,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->offer->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.offer', with: [
            'stopUrl' => \App\Support\Unsubscribe::url((string) $this->alert->email),
        ]);
    }

    /** Lets mail apps show their own unsubscribe button. */
    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.\App\Support\Unsubscribe::url((string) $this->alert->email).'>']);
    }
}
