<?php

namespace App\Services\Admin;

use App\Models\Business;
use App\Models\City;
use App\Models\State;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Normalizer;

class States
{
    public const SORTS = ['id', 'name', 'status', 'createdAt'];

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'id';
        $query = State::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhereHas('cities', fn ($q) => $q->where('name', 'like', $like))))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $status === 'active' ? 1 : 0));
        $total = (clone $query)->count();
        $rows = $query->withCount('cities')->orderBy($sort, $direction === 'asc' ? 'asc' : 'desc')
            ->when($sort !== 'id', fn ($q) => $q->orderBy('id'))->forPage($page, $perPage)->get();
        $groups = State::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function find(int $id): State
    {
        $state = State::find($id) ?? throw new AdminError('State not found.');
        $state->setRelation('cities', City::withTrashed()->where('state_id', $state->id)->orderBy('id')->get());

        return $state;
    }

    public static function cities(State $state): array
    {
        return $state->cities->whereNull('deletedAt')->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (City $city) => ['id' => $city->id, 'name' => $city->name, 'status' => $city->status])->values()->all();
    }

    public static function key(string $value): string
    {
        return mb_strtolower(class_exists(Normalizer::class) ? (Normalizer::normalize($value, Normalizer::FORM_KC) ?: $value) : $value);
    }

    public static function save(User $actor, ?int $id, string $name, int $status, array $cities): State
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new AdminError('State name must contain 2 to 100 characters.', 'name');
        }

        try {
            return DB::transaction(fn () => self::write($actor, $id, $name, $status === 1 ? 1 : 0, $cities));
        } catch (UniqueConstraintViolationException) {
            throw new AdminError('A state or city with this name already exists.');
        }
    }

    private static function write(User $actor, ?int $id, string $name, int $status, array $input): State
    {
        $old = $id ? self::find($id) : null;
        $duplicate = State::withTrashed()->where('name', $name)->first();
        if ($duplicate && $duplicate->id !== $old?->id) {
            if (! $duplicate->trashed()) {
                throw new AdminError('A state with this name already exists.', 'name');
            }
            $duplicate->forceFill(['name' => "{$duplicate->name}__deleted_{$duplicate->id}_".now()->getTimestampMs()])->save();
        }

        $names = [];
        $used = [];
        $rows = array_map(function (array $city) use ($old, &$names, &$used) {
            $cityName = trim((string) ($city['name'] ?? ''));
            if (mb_strlen($cityName) < 2) {
                throw new AdminError('Each city name must contain at least 2 characters.');
            }
            $key = self::key($cityName);
            if (isset($names[$key])) {
                throw new AdminError("City '{$cityName}' is listed more than once.");
            }
            $names[$key] = true;
            $existing = isset($city['id'])
                ? $old?->cities->first(fn (City $item) => $item->id === (int) $city['id'] && ! $item->deletedAt)
                : $old?->cities->first(fn (City $item) => self::key($item->name) === $key);
            if (isset($city['id']) && ! $existing) {
                throw new AdminError('One of the cities does not belong to this state.');
            }
            if ($existing && isset($used[$existing->id])) {
                throw new AdminError('The same city cannot be submitted twice.');
            }
            if ($existing) {
                $used[$existing->id] = true;
            }

            return ['existing' => $existing, 'name' => $cityName, 'status' => (int) ($city['status'] ?? 1) === 1 ? 1 : 0];
        }, $input);

        $removed = $old ? $old->cities->filter(fn (City $city) => ! $city->deletedAt && ! isset($used[$city->id]))->values() : collect();
        foreach ($removed as $city) {
            if (Business::where('state', $old->name)->where('city', $city->name)->exists()) {
                throw new AdminError("City '{$city->name}' is used by a business. Reassign the business before removing it.");
            }
        }

        $state = $old ? State::findOrFail($old->id) : new State;
        $state->forceFill(['name' => $name, 'status' => $status])->save();

        $renames = array_values(array_filter($rows, fn ($row) => $row['existing'] && $row['existing']->name !== $row['name']));
        foreach ($renames as $row) {
            City::withTrashed()->whereKey($row['existing']->id)->update(['name' => "__edit_{$row['existing']->id}_".Str::uuid()]);
        }
        foreach ($rows as $row) {
            City::onlyTrashed()->where('state_id', $state->id)->where('name', $row['name'])->update(['name' => "{$row['name']}__deleted_".now()->getTimestampMs()]);
            $values = ['name' => $row['name'], 'status' => $row['status'], 'deletedAt' => null];
            if ($row['existing']) {
                City::withTrashed()->whereKey($row['existing']->id)->update($values);
            } else {
                City::create($values + ['state_id' => $state->id]);
            }
        }
        foreach ($removed as $city) {
            City::whereKey($city->id)->update(['name' => "{$city->name}__deleted_{$city->id}_".now()->getTimestampMs(), 'deletedAt' => now()]);
        }

        if ($old && ($old->name !== $name || $renames)) {
            $businesses = Business::withTrashed()->where('state', $old->name)->get(['id', 'city']);
            foreach ($renames as $row) {
                $ids = $businesses->filter(fn ($business) => self::key((string) $business->city) === self::key($row['existing']->name))->pluck('id');
                if ($ids->isNotEmpty()) {
                    Business::withTrashed()->whereIn('id', $ids)->update(['city' => $row['name']]);
                }
            }
            if ($old->name !== $name) {
                Business::withTrashed()->where('state', $old->name)->update(['state' => $name]);
            }
        }

        $saved = self::find($state->id);
        ActivityLogger::log($old ? 'UPDATE' : 'CREATE', 'States', $state->id, ($old ? 'Updated' : 'Created')." state '{$name}' and its cities", $actor->name,
            oldData: $old ? self::snapshot($old) : null, newData: self::snapshot($saved), userId: $actor->id);

        return $saved;
    }

    public static function toggle(User $actor, int $id): State
    {
        $state = self::find($id);
        $before = $state->status;
        $state->update(['status' => $before === 1 ? 0 : 1]);
        ActivityLogger::log('STATUS_CHANGE', 'States', $state->id, "Changed state '{$state->name}' status to ".($state->status === 1 ? 'Active' : 'Inactive'), $actor->name,
            oldData: ['status' => $before], newData: ['status' => $state->status], userId: $actor->id);

        return $state;
    }

    public static function delete(User $actor, int $id): State
    {
        $state = self::find($id);
        if ($state->cities->contains(fn (City $city) => ! $city->deletedAt)) {
            throw new AdminError('This state has attached cities. Remove or reassign them before deleting the state.');
        }
        if (Business::where('state', $state->name)->exists()) {
            throw new AdminError('This state is used by a business and cannot be deleted.');
        }
        $snapshot = self::snapshot($state);
        $name = $state->name;
        $state->forceFill(['name' => "{$name}__deleted_{$state->id}_".now()->getTimestampMs(), 'deletedAt' => now()])->save();
        ActivityLogger::log('DELETE', 'States', $state->id, "Deleted state '{$name}'", $actor->name, oldData: $snapshot, userId: $actor->id);
        $state->name = $name;

        return $state;
    }

    private static function snapshot(State $state): array
    {
        return [
            'name' => $state->name,
            'status' => $state->status,
            'cities' => $state->cities->whereNull('deletedAt')->map(fn (City $city) => ['id' => $city->id, 'name' => $city->name, 'status' => $city->status])->values()->all(),
        ];
    }
}
