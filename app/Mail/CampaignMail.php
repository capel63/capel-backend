<?php

namespace App\Mail;

use App\Services\Admin\Campaigns;
use App\Support\Mailer;
use App\Support\UnsubscribeLink;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class CampaignMail extends Mailable
{
    public function __construct(public array $campaign, public string $email)
    {
        $this->to($email);
    }

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address((string) config('mail.from.address'), config('mail.from.name') ?: 'Capel'), subject: $this->campaign['subject']);
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.UnsubscribeLink::url($this->email).'>']);
    }

    public function content(): Content
    {
        $logo = Mailer::logoFile();
        $data = [
            'campaign' => $this->campaign,
            'logoHeight' => Mailer::logoHeight($logo),
            'supportEmail' => config('mail.from.address'),
            'unsubscribeUrl' => UnsubscribeLink::url($this->email),
            'year' => now('Asia/Kolkata')->year,
        ];

        return new Content(view: 'mail.campaign', text: 'mail.campaign-text', with: $data + [
            'logo' => null,
            'logoFile' => $logo,
            'embed' => fn (string $name) => Campaigns::imageFile($name),
        ]);
    }
}
