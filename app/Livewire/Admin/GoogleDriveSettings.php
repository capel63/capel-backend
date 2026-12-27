<?php

namespace App\Livewire\Admin;

use App\Services\Admin\AdminError;
use App\Services\Admin\GoogleDrive;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Google Drive Settings')]
class GoogleDriveSettings extends Component
{
    public bool $drawer = false;

    public string $clientId = '';

    public string $clientSecret = '';

    public string $redirectUri = '';

    public array $fieldErrors = [];

    #[Locked]
    public bool $confirming = false;

    public function updated(string $property): void
    {
        unset($this->fieldErrors[$property]);
    }

    public function openDrawer(): void
    {
        if (! auth('admin')->user()->can('google_drive.configure')) {
            return;
        }
        $settings = GoogleDrive::status()['settings'];
        $this->fill(['drawer' => true, 'clientId' => $settings['clientId'] ?? '', 'clientSecret' => '', 'redirectUri' => $settings['redirectUri'] ?? GoogleDrive::defaultRedirect(), 'fieldErrors' => []]);
    }

    #[Renderless]
    public function revealSecret(): string
    {
        if (! auth('admin')->user()->can('google_drive.configure')) {
            return '';
        }
        try {
            return GoogleDrive::secret();
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return '';
        }
    }

    public function closeDrawer(): void
    {
        $this->fill(['drawer' => false, 'clientSecret' => '', 'fieldErrors' => []]);
    }

    public function save(): void
    {
        $actor = auth('admin')->user();
        if (! $actor->can('google_drive.configure')) {
            return;
        }
        $errors = [];
        if (mb_strlen(trim($this->clientId)) < 10) {
            $errors['clientId'] = 'Enter a valid Google OAuth Client ID.';
        }
        if (! GoogleDrive::status()['settings'] && mb_strlen(trim($this->clientSecret)) < 10) {
            $errors['clientSecret'] = 'Enter a valid Google OAuth Client Secret.';
        }
        if (filter_var(trim($this->redirectUri), FILTER_VALIDATE_URL) === false) {
            $errors['redirectUri'] = 'Enter a valid authorized redirect URI.';
        }
        $this->fieldErrors = $errors;
        if ($errors) {
            return;
        }
        try {
            GoogleDrive::save($actor, $this->clientId, $this->clientSecret, $this->redirectUri);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->closeDrawer();
        $this->toast('success', 'Google Drive OAuth configuration saved successfully.');
    }

    public function connect(): void
    {
        $actor = auth('admin')->user();
        if (! $actor->can('google_drive.connect')) {
            return;
        }
        try {
            $this->redirect(GoogleDrive::authorizationUrl($actor));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDisconnect(): void
    {
        $this->confirming = auth('admin')->user()->can('google_drive.disconnect');
    }

    public function closeConfirm(): void
    {
        $this->confirming = false;
    }

    public function disconnect(): void
    {
        $actor = auth('admin')->user();
        $this->confirming = false;
        if (! $actor->can('google_drive.disconnect')) {
            return;
        }
        try {
            $this->toast('success', GoogleDrive::disconnect($actor));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        return view('livewire.admin.google-drive-settings', GoogleDrive::status() + ['actor' => auth('admin')->user()]);
    }
}
