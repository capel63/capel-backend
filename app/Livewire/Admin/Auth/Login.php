<?php

namespace App\Livewire\Admin\Auth;

use App\Services\Admin\SignIn;
use App\Services\Admin\SignInError;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public string $captchaToken = '';

    public array $fieldErrors = [];

    public function mount(): void
    {
        if ($message = session()->pull('admin.login_error')) {
            $this->dispatch('toast', type: 'error', message: __($message));
        }
    }

    public function updated(string $property): void
    {
        unset($this->fieldErrors[$property]);
    }

    public function login(SignIn $signIn)
    {
        $email = trim($this->email);
        $this->fieldErrors = array_filter([
            'email' => $email === '' ? 'Email is required.' : (preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email) ? null : 'Please enter a valid email address.'),
            'password' => $this->password === '' ? 'Password is required.' : null,
        ]);
        if ($this->fieldErrors) {
            return;
        }
        if ($this->captchaToken === '') {
            return $this->toast('Please complete the security verification.');
        }

        try {
            $purpose = $signIn->login($email, $this->password, $this->captchaToken);
        } catch (SignInError $e) {
            $this->captchaToken = '';
            $this->dispatch('captcha-reset');

            return $this->toast($e->getMessage());
        }

        return $this->redirect($purpose === SignIn::SETUP ? '/admin/setup-2fa' : '/admin/verify-2fa', navigate: true);
    }

    private function toast(string $message): void
    {
        $this->dispatch('toast', type: 'error', message: __($message));
    }

    public function render()
    {
        return view('livewire.admin.auth.login')->title(__('Capel - Login'));
    }
}
