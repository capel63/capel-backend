<?php

namespace App\Services\Admin;

use App\Models\BusinessUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

class Roles
{
    public const SORTS = ['id', 'name', 'status', 'createdAt'];

    public const MODULES = [
        'roles' => ['Roles', 'ShieldCheck', 1], 'users' => ['Users', 'User', 2], 'categories' => ['Categories', 'LayoutGrid', 3],
        'subcategories' => ['Subcategories', 'Layers', 4], 'businesses' => ['Businesses', 'Building2', 5], 'variations' => ['Variations', 'Layers', 6],
        'products' => ['Products', 'Package', 7], 'notifications' => ['Notifications', 'Bell', 7.5], 'fcm_tokens' => ['Registered Devices', 'Bell', 7.6],
        'subscribers' => ['Subscribers', 'Bell', 7.7], 'contact_messages' => ['Contact Messages', 'Bell', 7.8], 'delivery_ranges' => ['Delivery Ranges', 'Truck', 7.9],
        'banners' => ['Banners', 'Image', 8], 'top_offers' => ['Slider', 'Tag', 8.5], 'google_drive' => ['Google Drive', 'HardDrive', 9],
        'database_backup' => ['Database Backup', 'Database', 10], 'activities' => ['Activities', 'Activity', 11], 'policy_content' => ['Policy Content', 'FileText', 12],
    ];

    private const ACTIONS = [
        'read' => ['View', 1], 'view' => ['View', 1], 'view_token' => ['View Full Token', 2], 'create' => ['Create', 2], 'update' => ['Edit', 3],
        'edit' => ['Edit', 3], 'delete' => ['Delete', 4], 'change_password' => ['Change Password', 5], 'manage_2fa' => ['Manage 2FA', 6],
        'reset_2fa' => ['Reset 2FA', 7], 'send' => ['Send Now', 5], 'campaign' => ['Send Campaign', 5], 'schedule' => ['Schedule / Cancel', 6],
        'configure' => ['Configure', 8], 'connect' => ['Connect', 8], 'disconnect' => ['Disconnect', 9],
    ];

    private const FORBIDDEN = 'This action exceeds your administrative permissions.';

    private const BUSINESS_NAMES = ['business', 'business owner'];

    public static function page(User $actor, string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $base = fn () => Role::query()->when(! $actor->isSuperAdmin(), fn ($q) => $q->whereKeyNot(User::SUPER_ADMIN_ROLE)
            ->where('name', '!=', 'Super Admin')->whereKeyNot($actor->role_id));
        $query = $base()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        $total = (clone $query)->count();
        $rows = $query->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'id', $direction === 'asc' ? 'asc' : 'desc')->forPage($page, $perPage)->get();

        $ids = $rows->pluck('id');
        $permissionCount = Permission::count();
        $assigned = DB::table('role_permissions')->whereIn('role_id', $ids)->selectRaw('role_id, COUNT(*) AS total')->groupBy('role_id')->pluck('total', 'role_id');
        $users = self::assignedCounts($ids->all());
        $rows->each(fn (Role $role) => $role->setAttribute('permissions_count', $role->id === User::SUPER_ADMIN_ROLE ? $permissionCount : (int) ($assigned[$role->id] ?? 0))
            ->setAttribute('users_count', $users[$role->id] ?? 0));
        $groups = $base()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'permissionTotal' => $permissionCount,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function assignedCounts(array $roleIds): array
    {
        $counts = [];
        $admins = User::whereIn('role_id', $roleIds)->selectRaw('role_id, COUNT(*) AS total')->groupBy('role_id')->pluck('total', 'role_id');
        $business = BusinessUser::whereIn('role_id', $roleIds)->whereHas('business')->selectRaw('role_id, COUNT(*) AS total')->groupBy('role_id')->pluck('total', 'role_id');
        foreach ($roleIds as $id) {
            $counts[$id] = (int) ($admins[$id] ?? 0) + (int) ($business[$id] ?? 0);
        }

        return $counts;
    }

    public static function modules(bool $businessRole): array
    {
        $modules = [];
        foreach (Permission::orderBy('id')->get(['id', 'name']) as $permission) {
            if ($businessRole && ! in_array($permission->name, BusinessUser::PERMISSIONS, true)) {
                continue;
            }
            [$module, $action] = array_pad(explode('.', $permission->name, 2), 2, 'access');
            $module = strtolower($module ?: 'other');
            $action = strtolower($action);
            $config = self::MODULES[$module] ?? [ucfirst($module), 'Layers', 99];
            $modules[$module] ??= ['key' => $module, 'title' => $config[0], 'icon' => $config[1], 'order' => $config[2], 'permissions' => []];
            $modules[$module]['permissions'][] = [
                'id' => $permission->id,
                'label' => self::ACTIONS[$action][0] ?? ucfirst(str_replace('_', ' ', $action)),
                'order' => self::ACTIONS[$action][1] ?? 99,
            ];
        }
        foreach ($modules as &$module) {
            usort($module['permissions'], fn ($a, $b) => $a['order'] <=> $b['order']);
        }

        return collect($modules)->sortBy('order')->values()->all();
    }

    public static function isBusinessRole(?string $name): bool
    {
        return in_array(mb_strtolower(trim((string) $name)), self::BUSINESS_NAMES, true);
    }

    public static function find(User $actor, int $id): Role
    {
        $role = Role::find($id) ?? throw new AdminError('Role not found');
        if (! $actor->isSuperAdmin() && ($role->id === User::SUPER_ADMIN_ROLE || $role->id === $actor->role_id)) {
            throw new AdminError('Access denied to this role');
        }

        return $role;
    }

    public static function permissionIds(Role $role): array
    {
        return $role->id === User::SUPER_ADMIN_ROLE
            ? Permission::orderBy('id')->pluck('id')->all()
            : DB::table('role_permissions')->where('role_id', $role->id)->pluck('permission_id')->map(fn ($id) => (int) $id)->all();
    }

    public static function save(User $actor, ?int $id, string $name, int $status, array $permissions): Role
    {
        $name = trim($name);
        $permissions = array_values(array_unique(array_map('intval', $permissions)));
        $old = $id ? (Role::find($id) ?? throw new AdminError('Role not found.')) : null;
        self::guard($actor, $old, $name, $old ? $status : null, $permissions);
        if (mb_strlen($name) < 2 || ! $permissions) {
            throw new AdminError('A valid name and at least one permission are required.');
        }
        $existing = $old ? null : Role::withTrashed()->where('name', $name)->first();
        if ($existing && ! $existing->trashed()) {
            throw new AdminError('A role with this name already exists.', 'name');
        }

        $role = self::write($existing?->id ?? $old?->id, $name, $status, $permissions);
        $old
            ? ActivityLogger::log('UPDATE', 'Roles', $role->id, "Updated role '{$role->name}'", $actor->name,
                oldData: ['name' => $old->name, 'status' => $old->status], newData: ['name' => $role->name, 'status' => $role->status, 'permissionIds' => $permissions], userId: $actor->id)
            : ActivityLogger::log('CREATE', 'Roles', $role->id, "Created or restored role '{$role->name}'", $actor->name,
                newData: ['name' => $role->name, 'permissionIds' => $permissions], userId: $actor->id);

        return $role;
    }

    private static function write(?int $id, string $name, int $status, array $permissions): Role
    {
        return DB::transaction(function () use ($id, $name, $status, $permissions) {
            if ($id === User::SUPER_ADMIN_ROLE || mb_strtolower($name) === 'super admin') {
                throw new AdminError('The system role is reserved.');
            }
            $oldName = $id ? Role::withTrashed()->whereKey($id)->value('name') : null;
            if ((self::isBusinessRole($name) || self::isBusinessRole($oldName)) && Permission::whereIn('id', $permissions)->where('name', 'like', 'notifications.%')->exists()) {
                throw new AdminError('Notification permissions cannot be assigned to business roles.');
            }
            $duplicate = Role::withTrashed()->where('name', $name)->first();
            if ($duplicate && $duplicate->id !== $id) {
                if (! $duplicate->trashed() || ! $id) {
                    throw new AdminError('A role with this name already exists.', 'name');
                }
                $duplicate->forceFill(['name' => "archived_{$duplicate->id}_".now()->getTimestampMs()])->save();
            }
            $values = ['name' => $name, 'status' => $status === 1 ? 1 : 0, 'deletedAt' => null];
            $role = $id ? Role::withTrashed()->findOrFail($id) : new Role;
            $role->forceFill($values)->save();
            DB::table('role_permissions')->where('role_id', $role->id)->delete();
            DB::table('role_permissions')->insert(array_map(fn ($permission) => ['role_id' => $role->id, 'permission_id' => $permission], $permissions));
            if ($id) {
                User::where('role_id', $id)->increment('tokenVersion');
            }

            return $role;
        });
    }

    public static function toggle(User $actor, int $id): Role
    {
        $role = Role::find($id) ?? throw new AdminError('Role not found');
        if ($role->id === User::SUPER_ADMIN_ROLE && $role->status === 1) {
            throw new AdminError('Super Admin role cannot be deactivated');
        }
        if ($role->name === 'Business' && $role->status === 1) {
            throw new AdminError('Business role cannot be deactivated');
        }
        if (! $actor->isSuperAdmin() && $role->id === $actor->role_id) {
            throw new AdminError('You cannot deactivate your own assigned role');
        }
        self::guard($actor, $role, null, null, null, toggling: true);

        $next = $role->status === 1 ? 0 : 1;
        $permissions = $role->permissionNames();
        $label = fn (int $status) => $status === 1 ? 'Active' : 'Inactive';
        DB::transaction(function () use ($role, $next) {
            $role->forceFill(['status' => $next])->save();
            User::where('role_id', $role->id)->increment('tokenVersion');
        });
        $data = fn (int $status) => ['id' => $role->id, 'name' => $role->name, 'status' => $label($status), 'permissions_count' => count($permissions), 'permissions' => $permissions];
        ActivityLogger::log('STATUS_CHANGE', 'Roles', $role->id, "Changed role '{$role->name}' status to {$label($next)}", $actor->name,
            oldData: $data(1 - $next), newData: $data($next), userId: $actor->id);

        return $role;
    }

    public static function delete(User $actor, int $id): Role
    {
        $role = Role::find($id) ?? throw new AdminError('Role not found');
        if ($role->id === User::SUPER_ADMIN_ROLE || $role->name === 'Business') {
            throw new AdminError("{$role->name} role cannot be deleted");
        }
        if (! $actor->isSuperAdmin() && $role->id === $actor->role_id) {
            throw new AdminError('You cannot delete your own assigned role');
        }
        self::guard($actor, $role, null, null, null, deleting: true);
        $assigned = self::assignedCounts([$role->id])[$role->id];
        if ($assigned > 0) {
            throw new AdminError("Cannot delete this role because {$assigned} user(s) are currently assigned to it");
        }
        $permissions = $role->permissionNames();
        $name = $role->name;
        $role->forceFill(['name' => "archived_{$role->id}_".now()->getTimestampMs(), 'deletedAt' => now()])->save();
        ActivityLogger::log('DELETE', 'Roles', $role->id, "Deleted role '{$name}'", $actor->name,
            oldData: ['id' => $role->id, 'name' => $name, 'status' => $role->status === 1 ? 'Active' : 'Inactive', 'permissions_count' => count($permissions), 'permissions' => $permissions],
            newData: ['deleted' => true, 'deletedAt' => now()->utc()->format('Y-m-d\TH:i:s.v\Z')], userId: $actor->id);
        $role->name = $name;

        return $role;
    }

    private static function guard(User $actor, ?Role $role, ?string $name, ?int $status, ?array $permissions, bool $toggling = false, bool $deleting = false): void
    {
        $super = $actor->isSuperAdmin();
        $reserved = ['super admin', ...self::BUSINESS_NAMES];
        $businessRole = false;
        if ($role?->id === User::SUPER_ADMIN_ROLE) {
            throw new AdminError(self::FORBIDDEN);
        }
        if ($role) {
            $businessRole = self::isBusinessRole($role->name);
            if ($businessRole) {
                if (! $super || $deleting || ($toggling && $role->status === 1)) {
                    throw new AdminError(self::FORBIDDEN);
                }
                if ($name !== null && ($name !== $role->name || ($status !== null && $status !== $role->status))) {
                    throw new AdminError(self::FORBIDDEN);
                }
            } elseif ($name !== null && in_array(mb_strtolower($name), $reserved, true)) {
                throw new AdminError(self::FORBIDDEN);
            }
            if (! $super && ($role->id === $actor->role_id || ! Users::withinScope($actor, $role->id))) {
                throw new AdminError(self::FORBIDDEN);
            }
        } elseif ($name !== null) {
            if (in_array(mb_strtolower($name), $reserved, true)) {
                throw new AdminError(self::FORBIDDEN);
            }
            $existing = Role::withTrashed()->where('name', $name)->first();
            if ($existing && ! $super && ! Users::withinScope($actor, $existing->id)) {
                throw new AdminError(self::FORBIDDEN);
            }
        }
        if ($permissions !== null) {
            $names = Permission::whereIn('id', $permissions)->pluck('name');
            if ($names->count() !== count($permissions)) {
                throw new AdminError('Unknown permission.');
            }
            if ($businessRole && $names->diff(BusinessUser::PERMISSIONS)->isNotEmpty()) {
                throw new AdminError('Only business permissions can be assigned to this role.');
            }
            if (! $super && $names->diff($actor->permissions())->isNotEmpty()) {
                throw new AdminError(self::FORBIDDEN);
            }
        }
    }
}
