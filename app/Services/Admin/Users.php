<?php

namespace App\Services\Admin;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Totp;
use Illuminate\Support\Facades\DB;

class Users
{
    public const SORTS = ['id', 'name', 'email', 'status', 'createdAt'];

    private const FORBIDDEN = 'This action exceeds your administrative permissions.';

    public static function page(User $actor, string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $base = fn () => User::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->whereKeyNot($actor->id)->where('role_id', '!=', User::SUPER_ADMIN_ROLE));
        $query = $base()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', function ($q) use ($search) {
                $roleIds = Role::where('name', 'like', "%{$search}%")->pluck('id');
                $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")->when($roleIds->isNotEmpty(), fn ($q) => $q->orWhereIn('role_id', $roleIds)));
            });

        $total = (clone $query)->count();
        $rows = $query->with('role:id,name')
            ->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'id', $direction === 'asc' ? 'asc' : 'desc')
            ->forPage($page, $perPage)
            ->get(['id', 'name', 'email', 'phone', 'role_id', 'status', 'twoFactorEnabled', 'createdAt']);
        $groups = $base()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function roleOptions(User $actor): array
    {
        return Role::where('status', 1)->where('name', '!=', 'Business')
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->whereKeyNot(User::SUPER_ADMIN_ROLE)->where('name', '!=', 'Super Admin'))
            ->orderBy('id')->pluck('name', 'id')->all();
    }

    public static function find(User $actor, int $id): User
    {
        $user = User::with('role:id,name')->find($id);
        if (! $user || (! $actor->isSuperAdmin() && $user->isSuperAdmin())) {
            throw new AdminError('User not found');
        }

        return $user;
    }

    public static function save(User $actor, ?int $id, array $input): User
    {
        $target = $id ? self::find($actor, $id) : null;
        self::guardTarget($actor, $target);
        $roleId = filter_var($input['role_id'] ?? null, FILTER_VALIDATE_INT);
        self::guardRole($actor, $target, $roleId === false ? 0 : $roleId);

        $name = trim((string) ($input['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $status = (int) ($input['status'] ?? 1) === 1 ? 1 : 0;
        if ($name === '') {
            throw new AdminError('Name is required', 'name');
        }
        if (mb_strlen($name) < 2) {
            throw new AdminError('Name must be at least 2 characters long', 'name');
        }
        if ($email === '') {
            throw new AdminError('Email address is required', 'email');
        }
        if (! preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)) {
            throw new AdminError('Please provide a valid email address', 'email');
        }
        if ($phone === '') {
            throw new AdminError('Phone number is required', 'phone');
        }
        if (strlen(preg_replace('/\D/', '', $phone)) !== 10) {
            throw new AdminError('Phone number must be exactly 10 digits', 'phone');
        }

        return $target ? self::update($actor, $target, $name, $email, $phone, $roleId, $status) : self::create($actor, $name, $email, $phone, (string) ($input['password'] ?? ''), $roleId, $status);
    }

    private static function create(User $actor, string $name, string $email, string $phone, string $password, int $roleId, int $status): User
    {
        if (strlen($password) < 10) {
            throw new AdminError('Password must be at least 10 characters long', 'password');
        }
        $role = Role::where('status', 1)->find($roleId) ?? throw new AdminError('Selected role does not exist', 'roleId');
        if ($roleId === User::SUPER_ADMIN_ROLE && ! $actor->isSuperAdmin()) {
            throw new AdminError('Only Super Admin can assign the Super Admin role', 'roleId');
        }
        $values = ['name' => $name, 'phone' => $phone, 'password' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), 'role_id' => $roleId, 'status' => $status];
        $existing = User::withTrashed()->where('email', $email)->first();
        if ($existing && ! $existing->trashed()) {
            throw new AdminError('A user with this email already exists', 'email');
        }

        if ($existing) {
            $existing->forceFill($values + ['tokenVersion' => $existing->tokenVersion + 1, 'deletedAt' => null])->save();
            ActivityLogger::log('CREATE', 'Users', $existing->id, "Restored and updated user '{$existing->name}'", $actor->name,
                oldData: ['id' => $existing->id, 'deleted' => true], newData: self::audit($existing, $role->name), userId: $actor->id);

            return $existing;
        }
        $user = User::create($values + ['email' => $email, 'tokenVersion' => 0]);
        ActivityLogger::log('CREATE', 'Users', $user->id, "Created user '{$user->name}' with role '{$role->name}'", $actor->name,
            newData: self::audit($user, $role->name), userId: $actor->id);

        return $user;
    }

    private static function update(User $actor, User $user, string $name, string $email, string $phone, int $roleId, int $status): User
    {
        $primary = $user->id === 1 && $user->isSuperAdmin();
        if ($primary && $status === 0) {
            throw new AdminError('Super Admin user cannot be deactivated');
        }
        if ($actor->id === $user->id && $status === 0) {
            throw new AdminError('You cannot deactivate your own account');
        }
        if ($roleId === User::SUPER_ADMIN_ROLE && ! $actor->isSuperAdmin()) {
            throw new AdminError('Only Super Admin can assign the Super Admin role', 'roleId');
        }
        if ($primary && $roleId !== User::SUPER_ADMIN_ROLE) {
            throw new AdminError('Super Admin user role cannot be changed', 'roleId');
        }
        if ($actor->id === $user->id && $roleId !== $user->role_id) {
            throw new AdminError('You cannot change your own role', 'roleId');
        }
        $role = Role::where('status', 1)->find($roleId) ?? throw new AdminError('Selected role does not exist', 'roleId');
        if ($user->isSuperAdmin() && ($status === 0 || $roleId !== User::SUPER_ADMIN_ROLE) && ! self::otherActiveSuperAdmin($user->id)) {
            throw new AdminError('At least one active Super Admin account must remain');
        }
        $duplicate = User::withTrashed()->where('email', $email)->whereKeyNot($user->id)->first();
        if ($duplicate && ! $duplicate->trashed()) {
            throw new AdminError('Another user with this email already exists', 'email');
        }

        $old = self::audit($user, $user->role?->name, true);
        DB::transaction(function () use ($duplicate, $user, $name, $email, $phone, $roleId, $status) {
            $duplicate?->forceFill(['email' => "{$duplicate->id}__archived_{$duplicate->email}"])->save();
            $user->forceFill(['name' => $name, 'email' => $email, 'phone' => $phone, 'role_id' => $roleId, 'status' => $status, 'tokenVersion' => $user->tokenVersion + 1])->save();
        });
        ActivityLogger::log('UPDATE', 'Users', $user->id, "Updated user '{$user->name}'", $actor->name,
            oldData: $old, newData: self::audit($user, $role->name, true), userId: $actor->id);

        return $user;
    }

    public static function toggle(User $actor, int $id): User
    {
        $user = self::find($actor, $id);
        self::guardTarget($actor, $user);
        if ($user->id === 1 && $user->isSuperAdmin()) {
            throw new AdminError('Super Admin user cannot be deactivated');
        }
        if ($actor->id === $user->id) {
            throw new AdminError('You cannot deactivate your own account');
        }
        if ($user->isSuperAdmin() && $user->status === 1 && ! self::otherActiveSuperAdmin($user->id)) {
            throw new AdminError('At least one active Super Admin account must remain');
        }
        $next = $user->status === 1 ? 0 : 1;
        $label = fn (int $status) => $status === 1 ? 'Active' : 'Inactive';
        $user->forceFill(['status' => $next, 'tokenVersion' => $user->tokenVersion + 1])->save();
        ActivityLogger::log('STATUS_CHANGE', 'Users', $user->id, "Changed user '{$user->name}' status to {$label($next)}", $actor->name,
            oldData: ['id' => $user->id, 'name' => $user->name, 'status' => $label(1 - $next)],
            newData: ['id' => $user->id, 'name' => $user->name, 'status' => $label($next)], userId: $actor->id);

        return $user;
    }

    public static function delete(User $actor, int $id): User
    {
        $user = self::find($actor, $id);
        self::guardTarget($actor, $user);
        if ($user->id === 1 && $user->isSuperAdmin()) {
            throw new AdminError('Super Admin account cannot be deleted');
        }
        if ($actor->id === $user->id) {
            throw new AdminError('You cannot delete your own account');
        }
        if ($user->isSuperAdmin() && ! self::otherActiveSuperAdmin($user->id)) {
            throw new AdminError('At least one active Super Admin account must remain');
        }
        $old = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone ?: null, 'role_id' => $user->role_id, 'status' => $user->status === 1 ? 'Active' : 'Inactive'];
        $user->forceFill(['email' => "{$user->id}__archived_{$user->email}", 'deletedAt' => now(), 'tokenVersion' => $user->tokenVersion + 1])->save();
        ActivityLogger::log('DELETE', 'Users', $user->id, "Deleted user '{$user->name}' ({$old['email']})", $actor->name,
            oldData: $old, newData: ['deleted' => true, 'deletedAt' => now()->utc()->format('Y-m-d\TH:i:s.v\Z')], userId: $actor->id);

        return $user;
    }

    public static function setPassword(User $actor, int $id, string $password, string $confirm): User
    {
        $user = self::find($actor, $id);
        self::guardTarget($actor, $user);
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            throw new AdminError('You are not authorized to change Super Admin password');
        }
        $password = trim($password);
        if ($password === '') {
            throw new AdminError('New password is required', 'newPassword');
        }
        if (strlen($password) < 10) {
            throw new AdminError('Password must be at least 10 characters long', 'newPassword');
        }
        if ($password !== trim($confirm)) {
            throw new AdminError('Passwords do not match', 'confirmPassword');
        }
        $user->forceFill(['password' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), 'tokenVersion' => $user->tokenVersion + 1])->save();
        ActivityLogger::log('PASSWORD_CHANGE', 'Users', $user->id, "Updated password for user '{$user->name}'", $actor->name,
            oldData: ['password' => '●●●●●●●●'], newData: ['password' => 'Password Changed'], userId: $actor->id);

        return $user;
    }

    public static function regenerateRecoveryCodes(User $actor, int $id): array
    {
        $user = self::find($actor, $id);
        self::guardTarget($actor, $user);
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            throw new AdminError('You are not authorized to regenerate recovery codes for Super Admin');
        }
        if (! $user->twoFactorEnabled) {
            throw new AdminError('Cannot regenerate recovery codes because user has not enabled Two-Factor Authentication.');
        }
        [$plain, $stored] = Totp::recoveryCodes();
        $user->forceFill(['twoFactorRecoveryCodes' => $stored])->save();
        ActivityLogger::log('2FA_RECOVERY_REGENERATED', 'Users', $user->id, "Admin '{$actor->name}' regenerated 2FA recovery backup codes for user '{$user->name}'", $actor->name, userId: $actor->id);

        return $plain;
    }

    public static function resetTwoFactor(User $actor, int $id): User
    {
        $user = self::find($actor, $id);
        self::guardTarget($actor, $user);
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            throw new AdminError('You are not authorized to reset Two-Factor Authentication for Super Admin');
        }
        $user->forceFill([
            'twoFactorEnabled' => false, 'twoFactorSecret' => null, 'twoFactorRecoveryCodes' => null,
            'twoFactorActivatedAt' => null, 'tokenVersion' => $user->tokenVersion + 1,
        ])->save();
        ActivityLogger::log('2FA_RESET', 'Users', $user->id, "Admin '{$actor->name}' reset Two-Factor Authentication for user '{$user->name}'. Active sessions revoked.", $actor->name, userId: $actor->id);

        return $user;
    }

    public static function withinScope(User $actor, int $roleId): bool
    {
        if ($roleId === User::SUPER_ADMIN_ROLE) {
            return false;
        }
        $role = Role::find($roleId);

        return ! $role || array_diff($role->permissionNames(), $actor->permissions()) === [];
    }

    private static function guardTarget(User $actor, ?User $target): void
    {
        if ($target && ! $actor->isSuperAdmin() && ! self::withinScope($actor, $target->role_id)) {
            throw new AdminError(self::FORBIDDEN);
        }
    }

    private static function guardRole(User $actor, ?User $target, int $roleId): void
    {
        $role = Role::where('status', 1)->find($roleId);
        if (! $role) {
            throw new AdminError('Please select an active role.', 'roleId');
        }
        if ($role->name === 'Business' || ($roleId === User::SUPER_ADMIN_ROLE && ! $actor->isSuperAdmin())) {
            throw new AdminError(self::FORBIDDEN);
        }
        if (! $actor->isSuperAdmin() && (! self::withinScope($actor, $roleId) || ($target?->id === $actor->id && $roleId !== $target->role_id))) {
            throw new AdminError(self::FORBIDDEN);
        }
    }

    private static function otherActiveSuperAdmin(int $exceptId): bool
    {
        return User::where('role_id', User::SUPER_ADMIN_ROLE)->where('status', 1)->whereKeyNot($exceptId)->exists();
    }

    private static function audit(User $user, ?string $roleName, bool $withRoleId = false): array
    {
        return array_filter([
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone ?: null,
            'role_id' => $withRoleId ? $user->role_id : false,
            'role_name' => $roleName ?? ($user->isSuperAdmin() ? 'Super Admin' : 'User'),
            'status' => $user->status === 1 ? 'Active' : 'Inactive',
        ], fn ($value) => $value !== false);
    }
}
