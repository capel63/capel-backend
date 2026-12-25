<?php

namespace App\Livewire\Business\Auth;

use App\Services\Business\SignIn;
use App\Services\Business\SignInError;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::business')]
class VerifyOtp extends Component
{
    #[Locked]
    public string $phone = '';

    #[Locked]
    public int $requestedAt = 0;

    public string $code = '';

    public string $captchaToken = '';

    public function mount()
    {
        $this->phone = (string) session(SignIn::SESSION_PHONE, '');
        $this->requestedAt = (int) session(SignIn::SESSION_REQUESTED_AT, 0);
        if (! preg_match('/^\d{10}$/', $this->phone)) {
            return $this->redirect('/business/login', navigate: true);
        }
    }

    public function verify(SignIn $signIn)
    {
        $this->code = substr(preg_replace('/\D/', '', $this->code), 0, 6);
        if (strlen($this->code) !== 6) {
            $this->dispatch('otp-focus');

            return $this->toast('error', $this->code === '' ? 'Please enter the 6-digit OTP.' : 'Please enter all 6 digits.');
        }
        if ($this->captchaToken === '') {
            return $this->toast('error', 'Please complete the security verification.');
        }

        try {
            $user = $signIn->verifyOtp($this->phone, $this->code, $this->captchaToken);
        } catch (SignInError $e) {
            $this->dispatch('captcha-reset');
            $this->dispatch('otp-focus');

            return $this->toast('error', $e->getMessage());
        }

        session()->flash('toast', ['success', __('OTP verified successfully.')]);

        return $this->redirect($user ? "/businesses/{$user->business_id}/dashboard" : '/business/register', navigate: true);
    }

    public function resend(SignIn $signIn): void
    {
        if (now()->getTimestampMs() < $this->requestedAt + 60_000) {
            return;
        }
        if ($this->captchaToken === '') {
            $this->toast('error', 'Please complete the security verification before resending OTP.');

            return;
        }

        try {
            $signIn->requestOtp($this->phone, $this->captchaToken);
        } catch (SignInError $e) {
            $this->dispatch('captcha-reset');
            $this->toast('error', $e->getMessage());

            return;
        }

        $this->dispatch('captcha-reset');
        $this->requestedAt = (int) session(SignIn::SESSION_REQUESTED_AT, now()->getTimestampMs());
        $this->code = '';
        $this->dispatch('otp-cleared');
        $this->toast('success', 'A new verification code was sent to your WhatsApp.');
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.business.auth.verify-otp')->title(__('Capel - Verify Mobile Number'));
    }
}
