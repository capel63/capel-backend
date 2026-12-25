<?php

namespace App\Livewire\Admin;

use App\Services\Admin\AdminError;
use App\Services\Admin\DatabaseBackups;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Database Backup')]
class DatabaseBackupSettings extends Component
{
    public string $search = '';

    public string $status = 'all';

    public string $sort = 'createdAt';

    public string $direction = 'desc';

    public int $page = 1;

    public int $perPage = 10;

    #[Locked]
    public bool $confirming = false;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'SUCCESS', 'FAILED'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, DatabaseBackups::SORTS, true)) {
            $this->direction = $this->sort === $field ? ($this->direction === 'asc' ? 'desc' : 'asc') : 'desc';
            $this->sort = $field;
            $this->page = 1;
        }
    }

    public function setPerPage(int $size): void
    {
        $this->perPage = in_array($size, [10, 25, 50, 100], true) ? $size : 10;
        $this->page = 1;
    }

    public function gotoPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    private function canCreate(): bool
    {
        return auth('admin')->user()->can(['database_backup.create', 'google_drive.configure']);
    }

    public function askBackup(): void
    {
        if (! $this->canCreate()) {
            return;
        }
        if (! DatabaseBackups::driveConnected()) {
            $this->toast('error', 'Google Drive is not connected. Please connect Google Drive first.');

            return;
        }
        $this->confirming = true;
    }

    public function closeConfirm(): void
    {
        $this->confirming = false;
    }

    public function backup(): void
    {
        $this->confirming = false;
        if (! $this->canCreate()) {
            return;
        }
        $actor = auth('admin')->user();
        try {
            DatabaseBackups::create($actor->id, $actor->name ?: 'Administrator');
            $this->toast('success', 'Database backup created and uploaded to Google Drive successfully.');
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
        $result = DatabaseBackups::page($this->search, $this->status, $this->sort, $this->direction, $this->page, $this->perPage);

        return view('livewire.admin.database-backup-settings', $result + [
            'canCreate' => $this->canCreate(),
            'driveConnected' => DatabaseBackups::driveConnected(),
            'query' => trim($this->search),
        ]);
    }
}
