<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\Roles as RoleService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class Roles extends Component
{
    public string $search = '';

    public string $status = 'all';

    public string $sort = 'id';

    public string $direction = 'desc';

    public int $perPage = 10;

    public int $page = 1;

    public bool $drawer = false;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public int $formStatus = 1;

    public array $selected = [];

    public array $fieldErrors = [];

    #[Locked]
    public ?array $confirm = null;

    private function actor(): User
    {
        return auth('admin')->user();
    }

    private function allowed(string $permission): bool
    {
        if ($this->actor()->can($permission)) {
            return true;
        }
        $this->toast('error', 'You do not have permission for this action.');

        return false;
    }

    public function updated(string $property): void
    {
        unset($this->fieldErrors[$property]);
        if ($property === 'search') {
            $this->page = 1;
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, RoleService::SORTS, true)) {
            return;
        }
        $this->direction = $this->sort === $field && $this->direction === 'asc' ? 'desc' : 'asc';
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

    public function create(): void
    {
        if ($this->allowed('roles.create')) {
            $this->fill(['editingId' => null, 'name' => '', 'formStatus' => 1, 'selected' => [], 'fieldErrors' => [], 'drawer' => true]);
        }
    }

    public function edit(int $id): void
    {
        if (! $this->allowed('roles.update')) {
            return;
        }
        try {
            $role = RoleService::find($this->actor(), $id);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->fill(['editingId' => $role->id, 'name' => $role->name, 'formStatus' => $role->status, 'selected' => RoleService::permissionIds($role), 'fieldErrors' => [], 'drawer' => true]);
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    private function editingRole(): ?Role
    {
        return $this->editingId ? Role::find($this->editingId) : null;
    }

    private function assignableIds(): array
    {
        $business = RoleService::isBusinessRole($this->editingRole()?->name);

        return collect(RoleService::modules($business))->flatMap(fn ($module) => array_column($module['permissions'], 'id'))->all();
    }

    public function togglePermission(int $id): void
    {
        if ($this->editingId === User::SUPER_ADMIN_ROLE) {
            return;
        }
        $this->selected = in_array($id, $this->selected, true) ? array_values(array_diff($this->selected, [$id])) : [...$this->selected, $id];
        unset($this->fieldErrors['permissions']);
    }

    public function toggleModule(string $key): void
    {
        if ($this->editingId === User::SUPER_ADMIN_ROLE) {
            return;
        }
        $module = collect(RoleService::modules(RoleService::isBusinessRole($this->editingRole()?->name)))->firstWhere('key', $key);
        $ids = array_column($module['permissions'] ?? [], 'id');
        $this->selected = array_diff($ids, $this->selected) === [] ? array_values(array_diff($this->selected, $ids)) : array_values(array_unique([...$this->selected, ...$ids]));
        unset($this->fieldErrors['permissions']);
    }

    public function toggleAll(): void
    {
        if ($this->editingId === User::SUPER_ADMIN_ROLE) {
            return;
        }
        $ids = $this->assignableIds();
        $this->selected = array_diff($ids, $this->selected) === [] ? [] : $ids;
        unset($this->fieldErrors['permissions']);
    }

    public function save(): void
    {
        if ($this->editingId === User::SUPER_ADMIN_ROLE || ! $this->allowed($this->editingId ? 'roles.update' : 'roles.create')) {
            return;
        }
        $name = trim($this->name);
        $permissions = array_values(array_intersect(array_map('intval', $this->selected), $this->assignableIds()));
        $this->fieldErrors = array_filter([
            'name' => match (true) {
                $name === '' => 'Role name is required.',
                mb_strlen($name) < 2 => 'Role name must be at least 2 characters long.',
                mb_strlen($name) > 100 => 'Role name cannot exceed 100 characters.',
                default => null,
            },
            'permissions' => $permissions === [] ? 'Please select at least one role permission.' : null,
        ]);
        if ($this->fieldErrors) {
            return;
        }
        try {
            RoleService::save($this->actor(), $this->editingId, $name, $this->formStatus, $permissions);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
            $message = strtolower($e->getMessage());
            if (str_contains($message, 'name') || str_contains($message, 'exists')) {
                $this->fieldErrors['name'] = $e->getMessage();
            } elseif (str_contains($message, 'permission') && ! str_contains($message, 'administrative')) {
                $this->fieldErrors['permissions'] = $e->getMessage();
            }

            return;
        }
        $this->toast('success', $this->editingId ? 'Role updated successfully' : 'Role created successfully');
        $this->drawer = false;
    }

    public function toggle(int $id): void
    {
        if ($id === User::SUPER_ADMIN_ROLE) {
            $this->toast('error', 'Super Admin role status cannot be modified.');

            return;
        }
        if (! $this->allowed('roles.update')) {
            return;
        }
        try {
            $role = RoleService::toggle($this->actor(), $id);
            $this->toast('success', __('Role ":name" is now :status', ['name' => $role->name, 'status' => __($role->status === 1 ? 'Active' : 'Inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDelete(int $id): void
    {
        if (! $this->allowed('roles.delete')) {
            return;
        }
        try {
            $role = RoleService::find($this->actor(), $id);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        if ($role->id === User::SUPER_ADMIN_ROLE || $role->name === 'Business') {
            $this->toast('error', __(':name role cannot be deleted.', ['name' => $role->name]));

            return;
        }
        $users = RoleService::assignedCounts([$role->id])[$role->id];
        $this->confirm = ['kind' => $users > 0 ? 'blocked' : 'delete', 'id' => $role->id, 'name' => $role->name, 'users' => $users];
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || ! $this->allowed('roles.delete')) {
            return;
        }
        try {
            $role = RoleService::delete($this->actor(), $this->confirm['id']);
            $this->toast('success', __('Role ":name" deleted successfully.', ['name' => $role->name]));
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
        $actor = $this->actor();
        $load = fn () => RoleService::page($actor, trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $result = $load();
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = $load();
        }
        $editing = $this->drawer ? $this->editingRole() : null;

        return view('livewire.admin.roles', $result + [
            'actor' => $actor,
            'totalPages' => $totalPages,
            'editing' => $editing,
            'modules' => $this->drawer ? RoleService::modules(RoleService::isBusinessRole($editing?->name)) : [],
        ])->title(__('Capel - Roles'));
    }
}
