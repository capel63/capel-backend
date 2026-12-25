<?php

namespace App\Livewire\Admin;

use App\Services\Admin\SignIn;
use App\Services\Admin\SignInError;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class RecoveryCodes extends Component
{
    public bool $open = false;

    public string $password = '';

    public string $passwordError = '';

    #[Locked]
    public array $codes = [];

    #[Locked]
    public bool $downloaded = false;

    #[On('open-recovery-codes')]
    public function show(): void
    {
        $this->reset();
        $this->open = true;
    }

    public function close(): void
    {
        $this->reset();
    }

    public function updatedPassword(): void
    {
        $this->passwordError = '';
    }

    public function generate(SignIn $signIn): void
    {
        if (trim($this->password) === '') {
            $this->passwordError = 'Please enter your current password to confirm.';

            return;
        }
        try {
            $this->codes = $signIn->regenerateRecoveryCodes(auth('admin')->user(), $this->password);
        } catch (SignInError $e) {
            $this->passwordError = $e->getMessage();
            $this->dispatch('toast', type: 'error', message: __($e->getMessage()));

            return;
        }
        $this->password = '';
        $this->dispatch('toast', type: 'success', message: __('8 new recovery codes generated successfully!'));
    }

    public function download()
    {
        if (! $this->codes) {
            return null;
        }
        $this->downloaded = true;
        $lines = collect($this->codes)->map(fn ($code, $index) => ' #'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)." : {$code}")->implode("\n");
        $content = "Capel - Two-Factor Authentication Emergency Recovery Codes\nGenerated At: ".now('Asia/Kolkata')->format('d/m/Y, g:i:s a')
            ."\nEach code can only be used once.\n\n{$lines}\n\nStore these codes in a safe place.";

        return response()->streamDownload(fn () => print ($content), 'capel-recovery-codes-'.now()->utc()->format('Y-m-d').'.txt', [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function render()
    {
        $user = auth('admin')->user();

        return view('livewire.admin.recovery-codes', [
            'remaining' => $this->codes ? 8 : $user->unusedRecoveryCodes(),
            'total' => $this->codes ? 8 : (count($user->twoFactorRecoveryCodes ?? []) ?: 8),
        ]);
    }
}
