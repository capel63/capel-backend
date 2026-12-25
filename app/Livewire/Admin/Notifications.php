<?php

namespace App\Livewire\Admin;

use App\Models\PushNotification;
use App\Services\ActivityLogger;
use App\Services\Admin\AdminError;
use App\Services\Admin\Notifications as NotificationService;
use App\Services\Firebase\Messaging;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Capel - Notifications')]
class Notifications extends Component
{
    public string $search = '';

    public string $status = 'all';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $page = 1;

    public int $perPage = 10;

    #[Locked]
    public ?array $confirm = null;

    public bool $setup = false;

    public string $serviceAccount = '';

    #[Locked]
    public ?string $setupError = null;

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function setStatus(string $status): void
    {
        $this->status = array_key_exists($status, NotificationService::FILTERS) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (in_array($field, NotificationService::SORTS, true)) {
            $this->direction = $this->sort === $field ? ($this->direction === 'asc' ? 'desc' : 'asc') : 'asc';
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

    public function openSetup(): void
    {
        if (auth('admin')->user()->isSuperAdmin()) {
            $this->fill(['setup' => true, 'serviceAccount' => '', 'setupError' => null]);
        }
    }

    public function closeSetup(): void
    {
        $this->fill(['setup' => false, 'serviceAccount' => '', 'setupError' => null]);
    }

    public function saveSetup(): void
    {
        $actor = auth('admin')->user();
        if (! $actor->isSuperAdmin()) {
            return;
        }
        $json = $this->serviceAccount;
        if (trim($json) === '' || strlen($json) > 20000) {
            $this->setupError = __('Paste a service account JSON file up to 20 KB.');

            return;
        }
        try {
            Messaging::save($json);
        } catch (AdminError $e) {
            $this->setupError = __($e->getMessage());

            return;
        }
        ActivityLogger::log('CREATE', 'Notifications', null, 'Configured Firebase push notifications', $actor->name, userId: $actor->id);
        $this->closeSetup();
        $this->toast('success', 'Firebase configured successfully.');
    }

    public function askCancel(int $id): void
    {
        $item = auth('admin')->user()->can('notifications.schedule') ? PushNotification::find($id, ['id', 'title']) : null;
        $this->confirm = $item ? ['kind' => 'cancel', 'id' => $item->id, 'title' => $item->title] : null;
    }

    public function askDelete(int $id): void
    {
        $item = auth('admin')->user()->can('notifications.delete') ? PushNotification::find($id, ['id', 'title']) : null;
        $this->confirm = $item ? ['kind' => 'delete', 'id' => $item->id, 'title' => $item->title] : null;
    }

    public function closeConfirm(): void
    {
        $this->confirm = null;
    }

    public function confirmAction(): void
    {
        $actor = auth('admin')->user();
        $confirm = $this->confirm;
        $this->confirm = null;
        if (! $confirm || ! $actor->can($confirm['kind'] === 'delete' ? 'notifications.delete' : 'notifications.schedule')) {
            return;
        }
        try {
            $message = $confirm['kind'] === 'delete' ? NotificationService::delete($actor, $confirm['id']) : NotificationService::cancel($actor, $confirm['id']);
            $this->toast('success', $message);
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
        $ready = Messaging::configured();
        $result = $ready
            ? NotificationService::page($this->search, $this->status, $this->sort, $this->direction, $this->page, $this->perPage)
            : ['rows' => collect(), 'total' => 0, 'totalPages' => 1, 'counts' => []];

        return view('livewire.admin.notifications', $result + [
            'actor' => auth('admin')->user(),
            'ready' => $ready,
            'active' => $result['rows']->contains(fn ($item) => in_array($item->status, ['PROCESSING', 'QUEUED'], true)),
        ]);
    }
}
