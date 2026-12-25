<?php

namespace App\Livewire\Business\Auth;

use App\Services\Business\SignIn;
use App\Services\Business\SignInError;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::business')]
class Login extends Component
{
    public string $phone = '';

    public string $captchaToken = '';

    public string $error = '';

    public function mount(): void
    {
        session()->forget([SignIn::SESSION_SECRET, SignIn::SESSION_PHONE, SignIn::SESSION_REQUESTED_AT]);
    }

    public function sendOtp(SignIn $signIn)
    {
        $this->phone = substr(preg_replace('/\D/', '', $this->phone), 0, 10);
        $this->error = '';
        if ($this->phone === '') {
            $this->error = 'Please enter your mobile number.';

            return;
        }
        if (strlen($this->phone) !== 10) {
            $this->error = 'Please enter a valid 10-digit mobile number.';

            return;
        }
        if ($this->captchaToken === '') {
            return $this->toast('error', 'Please complete the security verification.');
        }

        try {
            $signIn->requestOtp($this->phone, $this->captchaToken);
        } catch (SignInError $e) {
            $this->dispatch('captcha-reset');
            if ($e->field) {
                $this->error = $e->getMessage();

                return;
            }

            return $this->toast('error', $e->getMessage());
        }

        session()->flash('toast', ['success', __('OTP sent to your WhatsApp successfully.')]);

        return $this->redirect('/business/verify-otp', navigate: true);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.business.auth.login')->title(__('Capel - Business Sign In'));
    }
}
