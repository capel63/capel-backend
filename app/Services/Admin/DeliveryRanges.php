<?php

namespace App\Services\Admin;

use App\Models\DeliveryRange;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

class DeliveryRanges
{
    public const SORTS = ['id', 'from_km', 'to_km', 'status'];

    public const MAX_KM = 10000;

    public static function label(DeliveryRange $range): string
    {
        return "{$range->from_km} to {$range->to_km} km";
    }

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $km = preg_match('/^\d+$/', $search) ? (int) $search : null;
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'from_km';
        $query = DeliveryRange::query()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $km !== null && $km <= self::MAX_KM ? $q->where('from_km', '<=', $km)->where('to_km', '>=', $km) : $q->whereRaw('1 = 0'));
        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $rows = $query->orderBy($sort, $direction === 'desc' ? 'desc' : 'asc')->when($sort !== 'id', fn ($q) => $q->orderBy('id'))
            ->forPage($page, $perPage)->get(['id', 'from_km', 'to_km', 'status']);
        $groups = DeliveryRange::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
            'nextFromKm' => (int) (DeliveryRange::max('to_km') ?? 0),
        ];
    }

    public static function save(User $actor, ?int $id, mixed $from, mixed $to, int $status): DeliveryRange
    {
        $isKm = fn ($value) => is_int($value) && $value >= 0 && $value <= self::MAX_KM;
        if (! $isKm($from) || ! $isKm($to)) {
            throw new AdminError('From and To must be whole numbers between 0 and '.self::MAX_KM.' km.');
        }
        if ($to <= $from) {
            throw new AdminError('To km must be greater than From km.');
        }
        if (! in_array($status, [0, 1], true)) {
            throw new AdminError('Invalid delivery range status.');
        }

        return DB::transaction(function () use ($actor, $id, $from, $to, $status) {
            $existing = $id ? DeliveryRange::lockForUpdate()->find($id) ?? throw new AdminError('Delivery range not found.') : null;
            $overlap = DeliveryRange::where('from_km', '<', $to)->where('to_km', '>', $from)->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->lockForUpdate()->first();
            if ($overlap) {
                throw new AdminError('This range overlaps with '.self::label($overlap).'.');
            }
            $old = $existing ? self::full($existing) : null;
            $range = $existing ?? new DeliveryRange;
            $range->forceFill(['from_km' => $from, 'to_km' => $to, 'status' => $status])->save();
            ActivityLogger::log($existing ? 'UPDATE' : 'CREATE', 'Delivery Ranges', $range->id, ($existing ? 'Updated' : 'Created').' delivery range '.self::label($range), $actor->name,
                oldData: $old, newData: ['id' => $range->id, 'from_km' => $range->from_km, 'to_km' => $range->to_km, 'status' => $range->status], userId: $actor->id);

            return $range;
        });
    }

    public static function toggle(User $actor, int $id): DeliveryRange
    {
        $range = DeliveryRange::find($id) ?? throw new AdminError('Delivery range not found.');
        $before = $range->status === 1 ? 'Active' : 'Inactive';
        $range->update(['status' => $range->status === 1 ? 0 : 1]);
        $after = $range->status === 1 ? 'Active' : 'Inactive';
        ActivityLogger::log('STATUS_CHANGE', 'Delivery Ranges', $range->id, 'Changed status of delivery range '.self::label($range)." to {$after}", $actor->name,
            oldData: ['status' => $before], newData: ['status' => $after], userId: $actor->id);

        return $range;
    }

    public static function delete(User $actor, int $id): void
    {
        $range = DeliveryRange::find($id) ?? throw new AdminError('Delivery range not found.');
        $old = self::full($range);
        $range->forceFill(['deletedAt' => now()])->save();
        ActivityLogger::log('DELETE', 'Delivery Ranges', $range->id, 'Soft deleted delivery range '.self::label($range), $actor->name, oldData: $old, userId: $actor->id);
    }

    private static function full(DeliveryRange $range): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');

        return [
            'id' => $range->id, 'from_km' => $range->from_km, 'to_km' => $range->to_km, 'status' => $range->status,
            'createdAt' => $iso($range->createdAt), 'updatedAt' => $iso($range->updatedAt), 'deletedAt' => $iso($range->deletedAt),
        ];
    }
}
