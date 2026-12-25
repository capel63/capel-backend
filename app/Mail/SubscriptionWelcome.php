<?php

namespace App\Mail;

use App\Support\Mailer;
use App\Support\UnsubscribeLink;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SubscriptionWelcome extends Mailable
{
    public function __construct(public string $email)
    {
        $this->to($email);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to Capel - your subscription is confirmed');
    }

    public function content(): Content
    {
        $logo = Mailer::logoFile();

        return new Content(view: 'mail.subscription', text: 'mail.subscription-text', with: [
            'logoFile' => $logo,
            'logoHeight' => Mailer::logoHeight($logo),
            'websiteUrl' => config('capel.website_url'),
            'playStoreUrl' => config('capel.play_store_url'),
            'supportEmail' => config('mail.from.address'),
            'unsubscribeUrl' => UnsubscribeLink::url($this->email),
            'year' => now('Asia/Kolkata')->year,
        ]);
    }
}
