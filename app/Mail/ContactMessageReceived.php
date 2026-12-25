<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Support\Mailer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactMessageReceived extends Mailable
{
    public function __construct(public ContactMessage $contact, array $recipients)
    {
        $this->to($recipients);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), 'Capel Website'),
            replyTo: [new Address($this->contact->email, $this->contact->name)],
            subject: 'New contact message: '.$this->contact->subject,
        );
    }

    public function content(): Content
    {
        $logo = Mailer::logoFile();

        return new Content(view: 'mail.contact', text: 'mail.contact-text', with: [
            'logoFile' => $logo,
            'logoHeight' => Mailer::logoHeight($logo),
            'year' => now('Asia/Kolkata')->year,
        ]);
    }
}
