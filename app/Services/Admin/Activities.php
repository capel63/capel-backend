<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class Activities
{
    public const SORTS = ['id', 'user_name', 'action', 'module', 'createdAt'];

    public const PRESETS = ['today', 'yesterday', '7days', '30days'];

    private const MODULE_PERMISSIONS = [
        'Auth' => 'users.read', 'Users' => 'users.read', 'Roles' => 'roles.read', 'Businesses' => 'businesses.read',
        'Banners' => 'banners.read', 'Categories' => 'categories.read', 'Subcategories' => 'subcategories.read', 'States' => 'states.read',
        'Delivery Ranges' => 'delivery_ranges.read', 'Google Drive' => 'google_drive.read', 'Products' => 'products.read',
        'Notifications' => 'notifications.read', 'Variations' => 'variations.read', 'Settings' => 'users.read', 'System Settings' => 'users.read',
    ];

    public static function page(User $actor, array $filters, string $search, string $sort, string $direction, int $page, int $perPage): array
    {
        $query = self::query($filters, $search);
        $total = (clone $query)->count();
        $direction = $direction === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'createdAt';
        $rows = $query->orderBy($sort, $direction)->when($sort !== 'id', fn ($q) => $q->orderBy('id', $direction))
            ->forPage($page, $perPage)->get()->map(fn (ActivityLog $activity) => self::redact($actor, $activity));

        return ['rows' => $rows, 'total' => $total];
    }

    private static function query(array $filters, string $search): Builder
    {
        $user = (string) ($filters['user'] ?? 'all');

        return ActivityLog::query()
            ->when($filters['modules'] ?? [], fn ($q, $modules) => $q->whereIn('module', $modules))
            ->when($filters['actions'] ?? [], fn ($q, $actions) => $q->whereIn('action', array_map('strtoupper', $actions)))
            ->when($user !== 'all' && $user !== '', fn ($q) => ctype_digit($user) ? $q->where('user_id', (int) $user) : $q->where('user_name', $user))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('createdAt', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('createdAt', '<=', $to))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '\\%_').'%';
                $q->where(fn ($q) => $q->where('description', 'like', $like)->orWhere('user_name', 'like', $like)
                    ->orWhere('module', 'like', $like)->orWhere('action', 'like', $like)->orWhere('ip_address', 'like', $like));
            });
    }

    public static function presetRange(string $preset): array
    {
        $now = now('Asia/Kolkata');
        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            '7days' => [$now->copy()->subDays(7), $now],
            '30days' => [$now->copy()->subDays(30), $now],
        };

        return [$from->utc()->format('Y-m-d H:i:s.v'), $to->utc()->format('Y-m-d H:i:s.v')];
    }

    public static function redact(User $actor, ActivityLog $activity): ActivityLog
    {
        $permission = self::MODULE_PERMISSIONS[$activity->module] ?? null;
        if ($actor->isSuperAdmin() || ($permission && $actor->can($permission))) {
            return $activity;
        }

        return $activity->setRawAttributes(['old_data' => null, 'new_data' => null, 'description' => "{$activity->action} in {$activity->module} (details restricted)."] + $activity->getAttributes());
    }

    public static function find(User $actor, int $id): ActivityLog
    {
        $activity = self::redact($actor, ActivityLog::find($id) ?? throw new AdminError('Activity log not found'));
        if ($activity->module === 'Products') {
            $activity->old_data = self::enrich($activity->old_data);
            $activity->new_data = self::enrich($activity->new_data);
        }

        return $activity;
    }

    private static function enrich(?array $data): ?array
    {
        if (! $data) {
            return $data;
        }
        foreach (['business' => Business::class, 'category' => Category::class, 'subcategory' => Subcategory::class] as $field => $model) {
            if (! empty($data["{$field}_id"]) && empty($data[$field]) && is_numeric($data["{$field}_id"])) {
                $name = $model::withoutGlobalScopes()->whereKey((int) $data["{$field}_id"])->value('name');
                if ($name !== null) {
                    $data[$field] = $name;
                }
            }
        }

        return $data;
    }

    public static function filterOptions(User $actor): array
    {
        $distinct = fn (string $column, array $defaults) => collect($defaults)->merge(ActivityLog::query()->distinct()->pluck($column)->filter())
            ->unique()->sort(SORT_STRING)->values()->all();

        $users = [];
        if ($actor->isSuperAdmin() || $actor->can('users.read')) {
            User::query()->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('role_id', '!=', User::SUPER_ADMIN_ROLE))
                ->orderBy('name')->get(['id', 'name', 'email'])
                ->each(function (User $user) use (&$users) {
                    $users[(string) $user->id] = ['id' => (string) $user->id, 'name' => $user->name, 'email' => $user->email];
                });
        }
        ActivityLog::query()->select('user_id', 'user_name')->distinct()->get()->each(function (ActivityLog $log) use (&$users) {
            if ($log->user_id && ! isset($users[(string) $log->user_id])) {
                $users[(string) $log->user_id] = ['id' => (string) $log->user_id, 'name' => $log->user_name ?: "User #{$log->user_id}", 'email' => ''];
            } elseif (! $log->user_id && $log->user_name && ! isset($users[$log->user_name])) {
                $users[$log->user_name] = ['id' => $log->user_name, 'name' => $log->user_name, 'email' => ''];
            }
        });
        $users = array_values($users);
        usort($users, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return [
            'users' => $users,
            'modules' => $distinct('module', ['Users', 'Roles', 'Auth']),
            'actions' => $distinct('action', ['CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT']),
        ];
    }

    public static function ist(ActivityLog $activity): Carbon
    {
        return Carbon::parse($activity->getRawOriginal('createdAt'), 'UTC')->timezone('Asia/Kolkata');
    }

    public static function actionLabel(string $action): string
    {
        return collect(preg_split('/[_\s]+/', strtolower($action), -1, PREG_SPLIT_NO_EMPTY))->map(fn ($word) => ucfirst($word))->implode(' ');
    }
}
