<?php

namespace App\Livewire;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Support\Attempts;
use App\Support\Mailer;
use Livewire\Component;
use Throwable;

class ContactForm extends Component
{
    public const FIELDS = ['name', 'phone', 'email', 'subject', 'message'];

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    public string $notice = '';

    public string $requestError = '';

    public function updated(string $field): void
    {
        if (! in_array($field, self::FIELDS, true)) {
            return;
        }
        if ($field === 'phone') {
            $this->phone = self::phoneDigits($this->phone);
        }
        $this->notice = '';
        if ($this->{$field} !== '' || $this->getErrorBag()->has($field)) {
            $this->check($field);
        }
    }

    public function send(): void
    {
        $this->notice = '';
        $this->requestError = '';
        $this->phone = self::phoneDigits($this->phone);

        $invalid = array_values(array_filter(self::FIELDS, fn ($field) => ! $this->check($field)));
        if ($invalid) {
            $this->dispatch('contact-invalid', field: $invalid[0]);

            return;
        }

        if (Attempts::tooMany('contact', $this->email)) {
            $this->requestError = Attempts::MESSAGE;

            return;
        }

        try {
            $saved = ContactMessage::create([
                'name' => trim($this->name),
                'phone' => preg_replace('/[\s-]/', '', trim($this->phone)),
                'email' => trim($this->email),
                'subject' => trim($this->subject),
                'message' => trim($this->message),
            ]);
        } catch (Throwable $e) {
            report($e);
            $this->requestError = 'Unable to check the form. Please try again.';

            return;
        }

        $this->reset(self::FIELDS);
        $this->resetErrorBag();
        $this->notice = 'Thank you! Your message has been sent. We will get back to you soon.';
        $this->dispatch('contact-sent');

        if (Mailer::configured()) {
            defer(fn () => self::emailTeam($saved));
        }
    }

    public static function emailTeam(ContactMessage $saved): void
    {
        try {
            Mailer::send(new ContactMessageReceived($saved, self::recipients()));
            $saved->update(['emailed' => true]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function recipients(): array
    {
        $saved = json_decode((string) Setting::valueOf('contact_form_recipients'), true);
        $list = array_values(array_filter(is_array($saved) ? $saved : [], fn ($email) => is_string($email) && preg_match(NewsletterForm::EMAIL, $email)));

        return $list ?: array_values(array_filter([config('mail.from.address')]));
    }

    public static function validateField(string $field, string $raw): ?string
    {
        $value = trim($raw);
        $length = mb_strlen($value);

        return match ($field) {
            'name' => $value === '' ? 'Full name is required.'
                : ($length < 2 || $length > 100 ? 'Full name must be 2 to 100 characters.' : null),
            'phone' => $value === '' ? 'Phone number is required.'
                : (! preg_match('/^(\+91)?[6-9]\d{9}$/', preg_replace('/[\s-]/', '', $value)) ? 'Please enter a valid 10-digit phone number.' : null),
            'email' => $value === '' ? 'Email address is required.'
                : ($length > 150 || ! preg_match(NewsletterForm::EMAIL, $value) ? 'Please enter a valid email address.' : null),
            'subject' => $value === '' ? 'Subject is required.'
                : ($length < 3 || $length > 150 ? 'Subject must be 3 to 150 characters.' : null),
            'message' => $value === '' ? 'Message is required.'
                : ($length < 10 || $length > 2000 ? 'Message must be 10 to 2000 characters.' : null),
        };
    }

    public static function phoneDigits(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return substr($digits, 0, 10);
    }

    private function check(string $field): bool
    {
        $this->resetErrorBag($field);
        $error = self::validateField($field, $this->{$field});
        if ($error !== null) {
            $this->addError($field, $error);
        }

        return $error === null;
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
