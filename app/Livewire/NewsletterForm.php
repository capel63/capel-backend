<?php

namespace App\Livewire;

use App\Mail\SubscriptionWelcome;
use App\Models\Subscriber;
use App\Support\Attempts;
use App\Support\MailDomain;
use App\Support\Mailer;
use Livewire\Component;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class NewsletterForm extends Component
{
    public const EMAIL = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/';

    private const INVALID = 'Please enter a valid email address.';

    private const UNAVAILABLE = 'Subscriptions are not available right now. Please try again later.';

    private const THANKS = 'Thank you for subscribing! Please check your email.';

    public string $email = '';

    public string $note = '';

    public bool $failed = false;

    public function subscribe(MailDomain $domains): void
    {
        $email = mb_strtolower(trim($this->email));
        if (mb_strlen($email) > 150 || ! preg_match(self::EMAIL, $email)) {
            $this->answer(self::INVALID, failed: true);

            return;
        }
        if (Attempts::tooMany('subscribe', $email)) {
            $this->answer(Attempts::MESSAGE, failed: true);

            return;
        }

        try {
            if (Subscriber::where('email', $email)->exists()) {
                $this->answer(self::THANKS);

                return;
            }
            if (! Mailer::configured()) {
                $this->answer(self::UNAVAILABLE, failed: true);

                return;
            }
            if (! $domains->receivesMail(substr(strrchr($email, '@'), 1))) {
                $this->answer(self::INVALID, failed: true);

                return;
            }
            Subscriber::createOrFirst(['email' => $email]);
        } catch (Throwable $e) {
            report($e);
            $this->answer(self::UNAVAILABLE, failed: true);

            return;
        }

        $this->answer(self::THANKS);
        defer(fn () => self::sendWelcome($email));
    }

    public static function sendWelcome(string $email): void
    {
        try {
            Mailer::send(new SubscriptionWelcome($email));
        } catch (TransportExceptionInterface $e) {
            report($e);
            if (in_array($e->getCode(), [550, 551, 553], true)) {
                Subscriber::where('email', $email)->delete();
            }
        }
    }

    private function answer(string $note, bool $failed = false): void
    {
        $this->note = $note;
        $this->failed = $failed;
        if (! $failed) {
            $this->email = '';
        }
    }

    public function render()
    {
        return view('livewire.newsletter-form');
    }
}
