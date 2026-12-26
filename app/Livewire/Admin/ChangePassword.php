<?php

namespace App\Livewire\Admin;

use App\Services\Admin\SignIn;
use App\Services\Admin\SignInError;
use App\Support\StrongPassword;
use Livewire\Attributes\On;
use Livewire\Component;

class ChangePassword extends Component
{
    public bool $open = false;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $confirmPassword = '';

    public array $fieldErrors = [];

    public bool $showGenerated = false;

    #[On('open-change-password')]
    public function show(): void
    {
        $this->reset();
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function updated(string $property): void
    {
        unset($this->fieldErrors[$property]);
    }

    public function generate(): void
    {
        $this->newPassword = $this->confirmPassword = StrongPassword::make();
        $this->showGenerated = true;
        unset($this->fieldErrors['newPassword'], $this->fieldErrors['confirmPassword']);
    }

    public function save(SignIn $signIn): void
    {
        $current = trim($this->currentPassword);
        $this->fieldErrors = array_filter([
            'currentPassword' => $current === '' ? 'Current password is required.' : null,
            'newPassword' => match (true) {
                $this->newPassword === '' => 'New password is required.',
                strlen($this->newPassword) < 10 => 'New password must be at least 10 characters long.',
                $current !== '' && $this->newPassword === $current => 'New password cannot be the same as current password.',
                default => null,
            },
            'confirmPassword' => match (true) {
                $this->confirmPassword === '' => 'Please confirm your new password.',
                $this->confirmPassword !== $this->newPassword => 'Passwords do not match.',
                default => null,
            },
        ]);
        if ($this->fieldErrors) {
            return;
        }

        try {
            $signIn->changePassword(auth('admin')->user(), $this->currentPassword, $this->newPassword, $this->confirmPassword);
        } catch (SignInError $e) {
            $this->dispatch('toast', type: 'error', message: __($e->getMessage()));
            if (str_contains(strtolower($e->getMessage()), 'current password')) {
                $this->fieldErrors['currentPassword'] = $e->getMessage();
            }

            return;
        }

        $this->dispatch('toast', type: 'success', message: __('Password changed. Other sessions have been revoked.'));
        $this->reset();
    }

    public function render()
    {
        return view('livewire.admin.change-password');
    }
}
