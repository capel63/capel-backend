<?php

namespace App\Livewire\Pages;

use App\Models\Subscriber;
use App\Support\UnsubscribeLink;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Unsubscribe | Capel')]
class Unsubscribe extends Component
{
    #[Locked]
    public string $email = '';

    #[Locked]
    public string $token = '';

    public string $state = 'ready';

    public string $message = '';

    public function mount(): void
    {
        $this->email = $this->queryValue('email');
        $this->token = $this->queryValue('token');

        if ($this->email === '' || $this->token === '') {
            $this->state = 'error';
            $this->message = 'This unsubscribe link is not valid.';
        }
    }

    public function unsubscribe(): void
    {
        $email = mb_strtolower(trim($this->email));
        if ($email === '' || ! UnsubscribeLink::valid($email, $this->token)) {
            $this->state = 'error';
            $this->message = 'This unsubscribe link is not valid.';

            return;
        }

        try {
            Subscriber::where('email', $email)->delete();
            $this->state = 'done';
            $this->message = 'You have been unsubscribed.';
        } catch (Throwable $e) {
            report($e);
            $this->state = 'error';
            $this->message = 'Unable to unsubscribe. Please try again.';
        }
    }

    public function render()
    {
        return view('livewire.pages.unsubscribe');
    }

    private function queryValue(string $key): string
    {
        $value = request()->query($key);

        return is_string($value) ? $value : '';
    }
}
