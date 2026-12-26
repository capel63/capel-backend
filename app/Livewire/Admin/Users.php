<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\Admin\AdminError;
use App\Services\Admin\Users as UserService;
use App\Support\StrongPassword;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin')]
class Users extends Component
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

    public string $email = '';

    public string $phone = '';

    public string $roleId = '';

    public string $password = '';

    public string $confirmPassword = '';

    public int $formStatus = 1;

    public array $fieldErrors = [];

    public bool $showGenerated = false;

    #[Locked]
    public ?int $passwordUserId = null;

    public string $newPassword = '';

    public string $confirmNewPassword = '';

    #[Locked]
    public ?int $recoveryUserId = null;

    #[Locked]
    public array $codes = [];

    #[Locked]
    public bool $downloaded = false;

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
        if ($property === 'phone') {
            $this->phone = substr(preg_replace('/\D/', '', $this->phone), 0, 10);
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all';
        $this->page = 1;
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, UserService::SORTS, true)) {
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
        if (! $this->allowed('users.create')) {
            return;
        }
        $this->openForm(null);
    }

    public function edit(int $id): void
    {
        if (! $this->allowed('users.update')) {
            return;
        }
        if ($user = $this->target($id)) {
            $this->openForm($user);
        }
    }

    private function openForm(?User $user): void
    {
        $this->fill([
            'editingId' => $user?->id, 'name' => $user->name ?? '', 'email' => $user->email ?? '', 'phone' => $user->phone ?? '',
            'roleId' => $user ? (string) $user->role_id : '', 'formStatus' => $user->status ?? 1,
            'password' => '', 'confirmPassword' => '', 'fieldErrors' => [], 'showGenerated' => false, 'drawer' => true,
        ]);
    }

    private function target(int $id): ?User
    {
        try {
            return UserService::find($this->actor(), $id);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return null;
        }
    }

    public function closeForm(): void
    {
        $this->drawer = false;
    }

    public function generatePassword(): void
    {
        $this->password = $this->confirmPassword = StrongPassword::make();
        $this->showGenerated = true;
        unset($this->fieldErrors['password'], $this->fieldErrors['confirmPassword']);
    }

    public function save(): void
    {
        if (! $this->allowed($this->editingId ? 'users.update' : 'users.create')) {
            return;
        }
        $editing = $this->editingId ? $this->target($this->editingId) : null;
        if ($this->editingId && ! $editing) {
            return;
        }
        $primary = $editing && $editing->id === 1 && $editing->isSuperAdmin();
        $name = trim($this->name);
        $email = trim($this->email);
        $phone = trim($this->phone);
        $roleId = (int) $this->roleId;
        $this->fieldErrors = array_filter([
            'name' => match (true) {
                $name === '' => 'Full name is required.',
                mb_strlen($name) < 2 => 'Full name must be at least 2 characters.',
                mb_strlen($name) > 100 => 'Full name cannot exceed 100 characters.',
                default => null,
            },
            'email' => $email === '' ? 'Email address is required.' : (preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email) ? null : 'Please enter a valid email address.'),
            'phone' => $phone === '' ? 'Phone number is required.' : (strlen($phone) !== 10 ? 'Please enter a valid 10-digit phone number.' : null),
            'roleId' => ! $primary && ($roleId === 0 || ($roleId === User::SUPER_ADMIN_ROLE && ! $this->actor()->isSuperAdmin())) ? 'Please select a role.' : null,
            'password' => $editing ? null : ($this->password === '' ? 'Password is required.' : (strlen($this->password) < 10 ? 'Password must be at least 10 characters.' : null)),
            'confirmPassword' => $editing ? null : ($this->confirmPassword === '' ? 'Confirm password is required.' : ($this->password !== $this->confirmPassword ? 'Passwords do not match.' : null)),
        ]);
        if ($this->fieldErrors) {
            return;
        }

        try {
            UserService::save($this->actor(), $this->editingId, [
                'name' => $name, 'email' => $email, 'phone' => $phone, 'role_id' => $primary ? User::SUPER_ADMIN_ROLE : $roleId,
                'status' => $this->formStatus, 'password' => $this->password,
            ]);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
            $message = strtolower($e->getMessage());
            $field = match (true) {
                str_contains($message, 'email') => 'email',
                str_contains($message, 'phone') => 'phone',
                str_contains($message, 'role') => 'roleId',
                default => null,
            };
            if ($field) {
                $this->fieldErrors[$field] = $e->getMessage();
            }

            return;
        }
        $this->toast('success', $this->editingId ? 'User updated successfully' : 'User created successfully');
        $this->drawer = false;
    }

    public function toggle(int $id): void
    {
        if (! $this->allowed('users.update')) {
            return;
        }
        try {
            $user = UserService::toggle($this->actor(), $id);
            $this->toast('success', __('User status changed to :status', ['status' => __($user->status === 1 ? 'Active' : 'Inactive')]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function askDelete(int $id): void
    {
        if (! $this->allowed('users.delete')) {
            return;
        }
        if (! $user = $this->target($id)) {
            return;
        }
        if ($user->id === 1 && $user->isSuperAdmin()) {
            $this->toast('error', 'Super Admin account cannot be deleted.');

            return;
        }
        $this->confirm = ['kind' => 'delete', 'id' => $user->id, 'name' => $user->name, 'error' => null];
    }

    public function askReset(int $id): void
    {
        if (! $this->allowed('users.reset_2fa')) {
            return;
        }
        if (! $user = $this->target($id)) {
            return;
        }
        if ($user->isSuperAdmin() && ! $this->actor()->isSuperAdmin()) {
            $this->toast('error', 'Super Admin 2FA cannot be reset.');

            return;
        }
        $this->confirm = ['kind' => 'reset', 'id' => $user->id, 'name' => $user->name, 'error' => null];
    }

    public function cancelConfirm(): void
    {
        $this->confirm = null;
    }

    public function delete(): void
    {
        if (! $this->confirm || ! $this->allowed('users.delete')) {
            return;
        }
        try {
            $user = UserService::delete($this->actor(), $this->confirm['id']);
            $this->toast('success', __('User ":name" deleted successfully.', ['name' => $user->name]));
            $this->confirm = null;
        } catch (AdminError $e) {
            $this->confirm = null;
            $this->toast('error', $e->getMessage());
        }
    }

    public function resetTwoFactor(): void
    {
        if (! $this->confirm || ! $this->allowed('users.reset_2fa')) {
            return;
        }
        try {
            $user = UserService::resetTwoFactor($this->actor(), $this->confirm['id']);
            $this->confirm = null;
            $this->toast('success', __('Two-Factor Authentication for ":name" has been reset. The user has been logged out and will be required to configure 2FA upon next login.', ['name' => $user->name]));
        } catch (AdminError $e) {
            $this->confirm['error'] = $e->getMessage();
        }
    }

    public function openPassword(int $id): void
    {
        if (! $this->allowed('users.change_password')) {
            return;
        }
        if (! $user = $this->target($id)) {
            return;
        }
        $this->fill(['passwordUserId' => $user->id, 'newPassword' => '', 'confirmNewPassword' => '', 'fieldErrors' => [], 'showGenerated' => false]);
    }

    public function closePassword(): void
    {
        $this->passwordUserId = null;
    }

    public function generateNewPassword(): void
    {
        $this->newPassword = $this->confirmNewPassword = StrongPassword::make();
        $this->showGenerated = true;
        unset($this->fieldErrors['newPassword'], $this->fieldErrors['confirmNewPassword']);
    }

    public function savePassword(): void
    {
        if (! $this->passwordUserId || ! $this->allowed('users.change_password')) {
            return;
        }
        $this->fieldErrors = array_filter([
            'newPassword' => $this->newPassword === '' ? 'New password is required.' : (strlen($this->newPassword) < 10 ? 'Password must be at least 10 characters long.' : null),
            'confirmNewPassword' => $this->confirmNewPassword === '' ? 'Confirm password is required.' : ($this->newPassword !== $this->confirmNewPassword ? 'Passwords do not match.' : null),
        ]);
        if ($this->fieldErrors) {
            return;
        }
        try {
            $user = UserService::setPassword($this->actor(), $this->passwordUserId, $this->newPassword, $this->confirmNewPassword);
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());

            return;
        }
        $this->passwordUserId = null;
        $this->toast('success', __('Password for ":name" updated successfully', ['name' => $user->name]));
    }

    public function openRecovery(int $id): void
    {
        if (! $this->allowed('users.manage_2fa')) {
            return;
        }
        $user = $this->target($id);
        if (! $user?->twoFactorEnabled) {
            return;
        }
        $this->fill(['recoveryUserId' => $user->id, 'codes' => [], 'downloaded' => false]);
    }

    public function closeRecovery(): void
    {
        $this->fill(['recoveryUserId' => null, 'codes' => [], 'downloaded' => false]);
    }

    public function generateCodes(): void
    {
        if (! $this->recoveryUserId || ! $this->allowed('users.manage_2fa')) {
            return;
        }
        try {
            $this->codes = UserService::regenerateRecoveryCodes($this->actor(), $this->recoveryUserId);
            $this->toast('success', __('8 new recovery codes generated for :name!', ['name' => User::find($this->recoveryUserId)->name]));
        } catch (AdminError $e) {
            $this->toast('error', $e->getMessage());
        }
    }

    public function downloadCodes()
    {
        $user = $this->recoveryUserId ? User::find($this->recoveryUserId) : null;
        if (! $user || ! $this->codes) {
            return null;
        }
        $this->downloaded = true;
        $lines = collect($this->codes)->map(fn ($code, $index) => ' #'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)." : {$code}")->implode("\n");
        $content = "Capel - Emergency 2FA Recovery Codes for: {$user->name} ({$user->email})\nGenerated By Administrator At: "
            .now('Asia/Kolkata')->format('d/m/Y, g:i:s a')."\nEach code can only be used once.\n\n{$lines}\n\nStore these codes in a safe and secure place.";
        $name = preg_replace('/[^a-z0-9]/', '-', mb_strtolower($user->name ?: 'user'));

        return response()->streamDownload(fn () => print ($content), "capel-recovery-{$name}-".now()->utc()->format('Y-m-d').'.txt', ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: __($message));
    }

    public function render()
    {
        $actor = $this->actor();
        $result = UserService::page($actor, trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        $totalPages = max(1, (int) ceil($result['total'] / $this->perPage));
        if ($this->page > $totalPages) {
            $this->page = $totalPages;
            $result = UserService::page($actor, trim($this->search), $this->status, $this->sort, $this->direction, $this->page, $this->perPage);
        }

        return view('livewire.admin.users', $result + [
            'actor' => $actor,
            'totalPages' => $totalPages,
            'roles' => $this->drawer ? UserService::roleOptions($actor) : [],
            'editing' => $this->editingId ? User::with('role:id,name')->find($this->editingId) : null,
            'passwordUser' => $this->passwordUserId ? User::find($this->passwordUserId) : null,
            'recoveryUser' => $this->recoveryUserId ? User::with('role:id,name')->find($this->recoveryUserId) : null,
        ])->title(__('Capel - Users'));
    }
}
