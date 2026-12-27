<?php

namespace App\Services\Admin;

use App\Models\Business;
use App\Models\BusinessNoticePopup;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessNoticePopups
{
    public const SORTS = ['id', 'title', 'status'];

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'id';
        $like = '%'.addcslashes($search, '\\%_').'%';
        $query = BusinessNoticePopup::query()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', $like)
                ->orWhereHas('businesses', fn ($q) => $q->where(fn ($q) => $q->where('businesses.name', 'like', $like)->orWhere('businesses.business_id', 'like', $like)))));
        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $rows = $query->withCount('businesses')->with(['businesses' => fn ($q) => $q->select(['businesses.id', 'businesses.name'])->orderBy('businesses.name')->limit(2)])
            ->orderBy($sort, $direction === 'asc' ? 'asc' : 'desc')->when($sort !== 'id', fn ($q) => $q->orderByDesc('id'))
            ->forPage($page, $perPage)->get();

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'totalPages' => $totalPages, 'counts' => self::counts()];
    }

    public static function counts(): array
    {
        $groups = BusinessNoticePopup::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)];
    }

    public static function businessOptions(): array
    {
        return Business::orderBy('name')->get(['id', 'business_id', 'name'])->map(fn ($business) => ['id' => $business->id, 'business_id' => $business->business_id, 'name' => $business->name])->all();
    }

    public static function save(User $actor, ?int $id, array $input, array $businessIds, int $status): BusinessNoticePopup
    {
        $fields = Settings::popupFields($input);
        if (! in_array($status, [0, 1], true)) {
            throw new AdminError('Invalid popup status.');
        }
        if (! $businessIds || count($businessIds) > 10000 || collect($businessIds)->contains(fn ($businessId) => ! is_int($businessId) || $businessId < 1)) {
            throw new AdminError('Select at least one business.');
        }
        $businessIds = array_values(array_unique($businessIds));
        if (Business::whereIn('id', $businessIds)->count() !== count($businessIds)) {
            throw new AdminError('One or more selected businesses were not found.');
        }

        return DB::transaction(function () use ($actor, $id, $fields, $businessIds, $status) {
            $existing = $id ? self::locked($id) : null;
            $old = $existing ? self::full($existing) : null;
            $popup = $existing ?? new BusinessNoticePopup;
            $popup->forceFill([
                'title' => $fields['title'], 'content' => $fields['content'], 'button_text' => $fields['button_text'] ?: null, 'redirect_url' => $fields['redirect_url'] ?: null,
                'status' => $status, 'revision' => (string) Str::uuid(),
            ])->save();
            $popup->businesses()->detach();
            $popup->businesses()->attach($businessIds);
            ActivityLogger::log($existing ? 'UPDATE' : 'CREATE', 'Settings', $popup->id, ($existing ? 'Updated' : 'Created').' business notice popup '.self::label($popup), $actor->name,
                oldData: $old, newData: self::full($popup), userId: $actor->id);

            return $popup;
        });
    }

    public static function toggle(User $actor, int $id): BusinessNoticePopup
    {
        return DB::transaction(function () use ($actor, $id) {
            $popup = self::locked($id);
            $before = $popup->status === 1 ? 'Active' : 'Inactive';
            $popup->update(['status' => $popup->status === 1 ? 0 : 1]);
            $after = $popup->status === 1 ? 'Active' : 'Inactive';
            ActivityLogger::log('STATUS_CHANGE', 'Settings', $popup->id, 'Changed status of business notice popup '.self::label($popup)." to {$after}", $actor->name,
                oldData: ['status' => $before], newData: ['status' => $after], userId: $actor->id);

            return $popup;
        });
    }

    public static function delete(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $popup = self::locked($id);
            $old = self::full($popup);
            $popup->delete();
            ActivityLogger::log('DELETE', 'Settings', $popup->id, 'Soft deleted business notice popup '.self::label($popup), $actor->name, oldData: $old, userId: $actor->id);
        });
    }

    private static function locked(int $id): BusinessNoticePopup
    {
        return BusinessNoticePopup::lockForUpdate()->find($id) ?? throw new AdminError('Popup not found.');
    }

    private static function label(BusinessNoticePopup $popup): string
    {
        return '"'.mb_substr($popup->title, 0, 100).'"';
    }

    private static function full(BusinessNoticePopup $popup): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');

        return [
            'id' => $popup->id, 'title' => $popup->title, 'content' => $popup->content, 'button_text' => $popup->button_text, 'redirect_url' => $popup->redirect_url,
            'status' => $popup->status, 'business_ids' => $popup->businesses()->pluck('businesses.id')->all(),
            'createdAt' => $iso($popup->createdAt), 'updatedAt' => $iso($popup->updatedAt),
        ];
    }
}
