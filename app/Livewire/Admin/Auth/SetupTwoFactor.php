<?php

namespace App\Livewire\Admin\Auth;

use App\Services\Admin\SignIn;
use App\Services\Admin\SignInError;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class SetupTwoFactor extends Component
{
    #[Locked]
    public string $email = '';

    #[Locked]
    public string $secret = '';

    #[Locked]
    public string $qrCode = '';

    #[Locked]
    public array $recoveryCodes = [];

    public int $step = 1;

    public string $tab = 'qr';

    public bool $confirmed = false;

    #[Locked]
    public bool $downloaded = false;

    public string $code = '';

    public function mount(SignIn $signIn)
    {
        if (! $signIn->pending(SignIn::SETUP)) {
            return $this->redirect('/admin/login', navigate: true);
        }
        try {
            $setup = $signIn->setup();
        } catch (SignInError $e) {
            return $this->backToLogin($e->getMessage());
        }
        $this->email = $setup['email'];
        $this->secret = $setup['secret'];
        $this->qrCode = $setup['qrCode'];
        $this->recoveryCodes = $setup['recoveryCodes'];
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'manual' ? 'manual' : 'qr';
    }

    public function goTo(int $step): void
    {
        if ($step === 3 && ! $this->confirmed) {
            $this->toast('error', 'Please confirm that you have saved your recovery codes before proceeding.');

            return;
        }
        $this->step = in_array($step, [1, 2, 3], true) ? $step : 1;
    }

    public function download()
    {
        $this->downloaded = $this->confirmed = true;
        $this->toast('success', 'Recovery codes text file downloaded.');
        $line = str_repeat('=', 66);
        $codes = collect($this->recoveryCodes)->map(fn ($code, $index) => ($index + 1).". {$code}")->implode("\n");
        $content = "{$line}\nCAPEL SECURITY - TWO-FACTOR AUTHENTICATION RECOVERY CODES\n{$line}\nAccount: {$this->email}\n"
            .'Generated: '.now('Asia/Kolkata')->format('d/m/Y, g:i:s a')."\n\nIMPORTANT INSTRUCTIONS:\n"
            ."- Each recovery code can ONLY be used ONCE.\n- Keep this text file safe and confidential. Do not share it with anyone.\n"
            ."- Use these codes if you lose access to your Authenticator app.\n\nYOUR RECOVERY CODES:\n{$codes}\n{$line}\n";

        return response()->streamDownload(fn () => print ($content), 'capel-recovery-codes-'.preg_replace('/[^a-zA-Z0-9]/', '_', $this->email ?: 'user').'.txt', [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function copied(): void
    {
        $this->confirmed = true;
    }

    public function activate(SignIn $signIn)
    {
        $code = preg_replace('/\D/', '', $this->code);
        if (strlen($code) !== 6) {
            return $this->toast('error', 'Please enter a complete 6-digit code from your authenticator app.');
        }
        try {
            $signIn->activate($code);
        } catch (SignInError $e) {
            if ($e->expired) {
                return $this->backToLogin($e->getMessage());
            }

            return $this->toast('error', $e->getMessage());
        }

        session()->flash('toast', ['success', __('Two-Factor Authentication activated successfully!')]);

        return $this->redirect($signIn->target(), navigate: true);
    }

    public function cancel(SignIn $signIn)
    {
        $signIn->cancel();

        return $this->redirect('/admin/login', navigate: true);
    }

    private function backToLogin(string $message)
    {
        session()->forget(SignIn::SESSION_PENDING);
        session()->flash('admin.login_error', $message);

        return $this->redirect('/admin/login', navigate: true);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.admin.auth.setup-two-factor')->title(__('Capel - Setup Two-Factor Authentication'));
    }
}
