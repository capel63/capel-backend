<?php

namespace App\Services\Admin;

use App\Models\AppSpecification;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AppSpecifications
{
    public const SORTS = ['id', 'key', 'value', 'sortOrder'];

    private const MAX_SORT = 2147483647;

    public static function page(string $search, string $sort, string $direction, int $page, int $perPage): array
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'sortOrder';
        $query = AppSpecification::query()->when($search !== '', fn ($q) => $q->where(function ($q) use ($search, $like) {
            $q->where('key', 'like', $like)->orWhere('value', 'like', $like);
            if (preg_match('/^\d+$/', $search) && (int) $search >= 1 && (int) $search <= self::MAX_SORT) {
                $q->orWhere('sortOrder', (int) $search);
            }
        }));
        $total = (clone $query)->count();
        $count = AppSpecification::count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $rows = $query->orderBy($sort, $direction === 'desc' ? 'desc' : 'asc')->when($sort !== 'id', fn ($q) => $q->orderBy('id'))->forPage($page, $perPage)->get();

        return ['rows' => $rows, 'total' => $total, 'count' => $count, 'nextSortOrder' => $count + 1, 'page' => $page, 'totalPages' => $totalPages];
    }

    public static function save(User $actor, ?int $id, string $key, string $value, int $sortOrder): AppSpecification
    {
        $key = trim($key);
        if ($key === '' || mb_strlen($key) > 100 || $sortOrder < 1 || $sortOrder > self::MAX_SORT) {
            throw new AdminError('Provide a key up to 100 characters, an optional text value, and a positive integer sort order.');
        }

        return DB::transaction(function () use ($actor, $id, $key, $value, $sortOrder) {
            $existing = $id ? AppSpecification::lockForUpdate()->find($id) ?? throw new AdminError('Specification not found.') : null;
            if (AppSpecification::where('key', $key)->when($id, fn ($q) => $q->whereKeyNot($id))->exists()) {
                throw new AdminError('A specification with this key already exists.');
            }
            $ordered = self::ordered();
            if ($existing && $sortOrder > $ordered->count()) {
                throw new AdminError("Sort Order must be between 1 and {$ordered->count()}.");
            }
            $position = $existing ? $sortOrder : $ordered->count() + 1;
            $old = $existing ? self::audit($existing) : null;
            $fields = ['key' => $key, 'value' => trim($value), 'sortOrder' => $position];
            if ($existing) {
                $existing->update($fields);
                $specification = $existing;
            } else {
                $specification = self::createOrRestore($fields);
            }
            $remaining = $ordered->reject(fn ($item) => $item->id === $specification->id)->values()->all();
            array_splice($remaining, $position - 1, 0, [$specification]);
            self::normalize(collect($remaining));
            $specification->refresh();
            ActivityLogger::log($existing ? 'UPDATE' : 'CREATE', 'Settings', $specification->id, ($existing ? 'Updated' : 'Created')." app specification key \"{$specification->key}\"", $actor->name,
                oldData: $old, newData: self::audit($specification), userId: $actor->id);

            return $specification;
        });
    }

    public static function delete(User $actor, int $id): AppSpecification
    {
        return DB::transaction(function () use ($actor, $id) {
            $specification = AppSpecification::lockForUpdate()->find($id) ?? throw new AdminError('Specification not found.');
            $old = self::audit($specification);
            $specification->forceFill(['deletedAt' => now()])->save();
            self::normalize(self::ordered());
            ActivityLogger::log('DELETE', 'Settings', $id, "Soft deleted app specification key \"{$specification->key}\"", $actor->name, oldData: $old, userId: $actor->id);

            return $specification;
        });
    }

    private static function ordered(): Collection
    {
        return AppSpecification::orderBy('sortOrder')->orderBy('id')->get();
    }

    private static function normalize(Collection $specifications): void
    {
        foreach ($specifications->values() as $index => $specification) {
            if ($specification->sortOrder !== $index + 1) {
                AppSpecification::whereKey($specification->id)->update(['sortOrder' => $index + 1]);
            }
        }
    }

    private static function createOrRestore(array $fields): AppSpecification
    {
        $deleted = AppSpecification::onlyTrashed()->where('key', $fields['key'])->orderBy('id')->first();
        if ($deleted) {
            $deleted->forceFill($fields + ['deletedAt' => null])->save();

            return $deleted;
        }

        return AppSpecification::create($fields);
    }

    private static function audit(AppSpecification $specification): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');

        return [
            'id' => $specification->id, 'key' => $specification->key, 'value' => $specification->value, 'sortOrder' => $specification->sortOrder,
            'createdAt' => $iso($specification->createdAt), 'updatedAt' => $iso($specification->updatedAt), 'deletedAt' => $iso($specification->deletedAt),
        ];
    }
}
