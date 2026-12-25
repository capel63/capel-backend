<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Slider;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class Sliders
{
    public const SORTS = ['id', 'code', 'category', 'sortOrder', 'status', 'createdAt'];

    private const KIND = 'slider';

    private const FOLDER = 'slider';

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $query = Slider::query()->with('category:id,name')
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', function ($q) use ($search) {
                if (! preg_match('/^\d+$/', $search) || (int) $search < 1 || (int) $search > 2147483647) {
                    return $q->whereRaw('1 = 0');
                }
                $number = (int) $search;
                $q->where(function ($q) use ($search, $number) {
                    $q->where('sortOrder', $number)->orWhere('code', $number);
                    if (preg_match('/^[1-9]\d{0,4}$/', $search)) {
                        $scale = 10 ** (6 - strlen($search));
                        $q->orWhere(fn ($q) => $q->where('code', '>=', $number * $scale)->where('code', '<', ($number + 1) * $scale));
                    }
                });
            });
        $total = (clone $query)->count();
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'sortOrder';
        $query = $sort === 'category'
            ? $query->orderBy(Category::withTrashed()->select('name')->whereColumn('categories.id', 'sliders.category_id'), $direction)
            : $query->orderBy($sort, $direction);
        $rows = $query->orderByDesc('id')->forPage($page, $perPage)->get();
        $groups = Slider::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function nextSortOrder(): int
    {
        return max(1, (int) Slider::orderByDesc('sortOrder')->orderByDesc('id')->value('sortOrder') + 1);
    }

    private static function category(mixed $value, ?int $existing): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || $id > 2147483647) {
            throw new AdminError('Select a category.', 'categoryId');
        }
        if ($id !== $existing && ! Category::where('status', 1)->whereKey($id)->exists()) {
            throw new AdminError('Select an active category.', 'categoryId');
        }

        return $id;
    }

    public static function save(User $actor, ?int $id, mixed $categoryId, int $status, ?UploadedFile $image): Slider
    {
        $old = $id ? (Slider::find($id) ?? throw new AdminError('Slider not found.')) : null;
        if (! $old && ! $image) {
            throw new AdminError('Offer image is required.', 'image');
        }
        $category = self::category($categoryId, $old?->category_id);
        $stored = $image ? ImageFiles::storeUpload(self::FOLDER, $image) : null;
        $status = $status === 0 ? 0 : 1;
        $before = $old ? self::audit($old, false) : null;

        try {
            $slider = DB::transaction(function () use ($old, $category, $status, $stored) {
                if (! $old) {
                    $slider = Slider::create(['code' => self::uniqueCode(), 'category_id' => $category, 'image' => $stored, 'sortOrder' => self::nextSortOrder(), 'status' => $status]);
                    ImageJobs::queueUpload(self::KIND, $slider->id, $stored, null);

                    return $slider;
                }
                if ($stored) {
                    if (ImageJobs::isLocal(self::KIND, $old->image)) {
                        ImageJobs::cancelPending(self::KIND, $old->id, $old->image);
                        ImageJobs::removeLocal(self::KIND, $old->image);
                    } else {
                        ImageJobs::queueDelete(self::KIND, $old->id, $old->image);
                    }
                    ImageJobs::queueUpload(self::KIND, $old->id, $stored, $old->image);
                }
                $slider = Slider::findOrFail($old->id);
                $slider->update(['category_id' => $category, 'status' => $status, 'sortOrder' => max(1, $old->sortOrder)] + ($stored ? ['image' => $stored] : []));

                return $slider;
            });
        } catch (Throwable $e) {
            ImageJobs::removeLocal(self::KIND, $stored);
            throw $e;
        }
        $slider->load('category:id,name');
        $old
            ? ActivityLogger::log('UPDATE', 'Slider', $slider->id, "Updated slider #{$slider->id}.", $actor->name, oldData: $before, newData: self::audit($slider), userId: $actor->id)
            : ActivityLogger::log('CREATE', 'Slider', $slider->id, "Created slider #{$slider->id}.", $actor->name, newData: self::audit($slider), userId: $actor->id);

        return $slider;
    }

    private static function uniqueCode(): int
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = random_int(100000, 999999);
            if (! Slider::withTrashed()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new AdminError('Unable to generate unique slider code, please try again.');
    }

    public static function toggle(User $actor, int $id): Slider
    {
        $slider = Slider::find($id) ?? throw new AdminError('Slider not found.');
        $before = $slider->status;
        $slider->update(['status' => $before === 1 ? 0 : 1]);
        ActivityLogger::log('STATUS_CHANGE', 'Slider', $slider->id, "Changed slider #{$slider->id} status to ".($slider->status ? 'Active' : 'Inactive').'.', $actor->name,
            oldData: ['status' => $before], newData: ['status' => $slider->status], userId: $actor->id);

        return $slider;
    }

    public static function reorder(User $actor, int $sourceId, int $targetId): string
    {
        if ($sourceId === $targetId) {
            return 'Slider order unchanged.';
        }
        $sliders = Slider::orderBy('sortOrder')->orderBy('id')->pluck('id')->all();
        $from = array_search($sourceId, $sliders, true);
        $to = array_search($targetId, $sliders, true);
        if ($from === false || $to === false) {
            throw new AdminError('Slider not found.');
        }
        array_splice($sliders, $from, 1);
        array_splice($sliders, $to, 0, [$sourceId]);
        DB::transaction(function () use ($sliders) {
            foreach ($sliders as $index => $sliderId) {
                Slider::whereKey($sliderId)->update(['sortOrder' => $index + 1]);
            }
        });
        ActivityLogger::log('UPDATE', 'Slider', $sourceId, 'Reordered sliders.', $actor->name, newData: ['order' => $sliders], userId: $actor->id);

        return 'Slider order updated successfully.';
    }

    public static function delete(User $actor, int $id): void
    {
        $slider = Slider::find($id) ?? throw new AdminError('Slider not found.');
        $old = self::audit($slider, false);
        DB::transaction(function () use ($slider) {
            $slider->forceFill(['deletedAt' => now()])->save();
            if (ImageJobs::isLocal(self::KIND, $slider->image)) {
                ImageJobs::cancelPending(self::KIND, $slider->id, $slider->image);
                ImageJobs::removeLocal(self::KIND, $slider->image);
            } else {
                ImageJobs::queueDelete(self::KIND, $slider->id, $slider->image);
            }
            foreach (Slider::orderBy('sortOrder')->orderBy('id')->pluck('id') as $index => $sliderId) {
                Slider::whereKey($sliderId)->update(['sortOrder' => $index + 1]);
            }
        });
        ActivityLogger::log('DELETE', 'Slider', $slider->id, "Deleted slider #{$slider->id}.", $actor->name, oldData: $old, userId: $actor->id);
    }

    public static function bulkImages(User $actor, string $archive): array
    {
        $items = CodeImageArchive::read($archive);
        $existing = Slider::get(['id', 'code', 'image'])->keyBy('code');
        $updated = 0;
        foreach ($items as $item) {
            $slider = $item['code'] !== null ? $existing->get($item['code']) : null;
            if (! $slider) {
                continue;
            }
            $image = ImageFiles::store(self::FOLDER, $item['bytes'], $item['mime']);
            $previous = $slider->image;
            try {
                $done = DB::transaction(function () use ($slider, $image, $previous) {
                    if (! Slider::whereKey($slider->id)->update(['image' => $image])) {
                        return false;
                    }
                    ImageJobs::cancelPending(self::KIND, $slider->id, $image);
                    ImageJobs::queueUpload(self::KIND, $slider->id, $image, $previous);

                    return true;
                });
            } catch (Throwable $e) {
                ImageJobs::removeLocal(self::KIND, $image);
                throw $e;
            }
            if (! $done) {
                ImageJobs::removeLocal(self::KIND, $image);
                $existing->forget($item['code']);

                continue;
            }
            ImageJobs::removeLocal(self::KIND, $previous);
            $slider->image = $image;
            $updated++;
        }
        $skipped = count($items) - $updated;
        ActivityLogger::log('UPDATE', 'Slider', null, "Bulk uploaded slider images: {$updated} updated, {$skipped} skipped.", $actor->name,
            newData: ['total' => count($items), 'createdCount' => 0, 'updatedCount' => $updated, 'skippedCount' => $skipped], userId: $actor->id);

        return ['updated' => $updated, 'skipped' => $skipped, 'total' => count($items), 'message' => "Bulk upload completed: {$updated} updated, {$skipped} skipped."];
    }

    private static function audit(Slider $slider, bool $withCategory = true): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
        $data = ['id' => $slider->id, 'code' => $slider->code, 'category_id' => $slider->category_id, 'image' => $slider->image, 'sortOrder' => $slider->sortOrder, 'status' => $slider->status,
            'createdAt' => $iso($slider->createdAt), 'updatedAt' => $iso($slider->updatedAt), 'deletedAt' => $iso($slider->deletedAt)];

        return $withCategory ? $data + ['category' => $slider->category ? ['id' => $slider->category->id, 'name' => $slider->category->name] : null] : $data;
    }
}
