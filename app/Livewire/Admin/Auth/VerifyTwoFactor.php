<?php

namespace App\Livewire\Admin\Auth;

use App\Services\Admin\SignIn;
use App\Services\Admin\SignInError;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class VerifyTwoFactor extends Component
{
    #[Locked]
    public string $email = '';

    public bool $recoveryMode = false;

    public string $code = '';

    public string $recoveryCode = '';

    public string $captchaToken = '';

    public function mount(SignIn $signIn)
    {
        $user = $signIn->pending(SignIn::VERIFY);
        if (! $user) {
            return $this->redirect('/admin/login', navigate: true);
        }
        $this->email = $user->email;
    }

    public function toggleMode(): void
    {
        $this->recoveryMode = ! $this->recoveryMode;
        $this->code = $this->recoveryCode = '';
    }

    public function verify(SignIn $signIn)
    {
        $code = $this->recoveryMode ? trim($this->recoveryCode) : preg_replace('/\D/', '', $this->code);
        if ($code === '' || (! $this->recoveryMode && strlen($code) !== 6)) {
            return $this->toast($this->recoveryMode ? 'Please enter a recovery code.' : 'Please enter the 6-digit code.');
        }
        if ($this->captchaToken === '') {
            return $this->toast('Please complete the security verification.');
        }

        try {
            $signIn->verify($code, $this->captchaToken);
        } catch (SignInError $e) {
            $this->captchaToken = '';
            $this->dispatch('captcha-reset');
            if ($e->expired) {
                session()->forget(SignIn::SESSION_PENDING);
                session()->flash('admin.login_error', $e->getMessage());

                return $this->redirect('/admin/login', navigate: true);
            }

            return $this->toast($e->getMessage() ?: 'Invalid authentication code.');
        }

        session()->flash('toast', ['success', __('Welcome back, :name!', ['name' => auth('admin')->user()->name])]);

        return $this->redirect($signIn->target(), navigate: true);
    }

    public function backToLogin(SignIn $signIn)
    {
        $signIn->cancel();

        return $this->redirect('/admin/login', navigate: true);
    }

    private function toast(string $message): void
    {
        $this->dispatch('toast', type: 'error', message: __($message));
    }

    public function render()
    {
        return view('livewire.admin.auth.verify-two-factor')->title(__('Capel - Two-Factor Authentication'));
    }
}
