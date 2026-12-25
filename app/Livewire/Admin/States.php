<?php

namespace App\Livewire\Admin;

use App\Models\State;
use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\States as StateService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class States extends Component
{
    public string $search = '';

    public string $status = 'all';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    #[Locked]
    public ?array $confirm = null;

    private function actor(): User
    {
        return auth('admin')->user();
    }

    private function allowed(string $permission, string $message): bool
    {
        if ($this->actor()->can($permission)) {
            return true;
        }
        $this->toast('error', $message);

        return false;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, StateService::SORTS, true)) {
            return;
        }
        $this->direction = $this->sort === $field && $this->direction === 'desc' ? 'asc' : 'desc';
        $this->sort = $field;
        $this->page = 1;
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

    public function toggle(int $id): void
    {
        if (! $this->allowed('states.update', 'You do not have permission to update states')) {
            return;
        }
        try {
            StateService::toggle($this->actor(), $id);
            $this->toast('success', 'State status updated successfully.');
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDelete(int $id): void
    {
        if (! $this->allowed('states.delete', 'You do not have permission to delete states')) {
            return;
        }
        $state = State::withCount('cities')->find($id);
        if (! $state) {
            $this->toast('error', 'State not found.');

            return;
        }
        $this->confirm = ['kind' => $state->cities_count > 0 ? 'cities' : 'delete', 'id' => $state->id, 'name' => $state->name, 'count' => $state->cities_count];
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || $this->confirm['kind'] !== 'delete' || ! $this->allowed('states.delete', 'You do not have permission to delete states')) {
            return;
        }
        try {
            StateService::delete($this->actor(), $this->confirm['id']);
            $this->toast('success', 'State deleted successfully.');
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
        $this->confirm = null;
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $load = fn () => StateService::page(trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }

        return view('livewire.admin.states', $result + ['actor' => $this->actor(), 'totalPages' => $totalPages])->title(__('Capel - States'));
    }
}
