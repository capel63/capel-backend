<?php

namespace App\Services\Admin;

use App\Models\Banner;
use App\Models\Category;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\SixDigitCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class Banners
{
    public const SORTS = ['id', 'code', 'category', 'sortOrder', 'status', 'createdAt'];

    private const KIND = 'banner';

    private const FOLDER = 'banners';

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $query = Banner::query()->with('category:id,name')
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->whereHas('category', fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '\\%_').'%'));
                SixDigitCode::orWhereMatches($q, $search);
            }));
        $total = (clone $query)->count();
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'sortOrder';
        $query = $sort === 'category'
            ? $query->orderBy(Category::withTrashed()->select('name')->whereColumn('categories.id', 'banners.category_id'), $direction)
            : $query->orderBy($sort, $direction);
        $rows = $query->orderBy('id')->forPage($page, $perPage)->get();
        $groups = Banner::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function nextSortOrder(): int
    {
        return max(1, (int) Banner::orderByDesc('sortOrder')->orderByDesc('id')->value('sortOrder') + 1);
    }

    public static function activeCategory(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || $id > 2147483647) {
            throw new AdminError('Select a valid category.', 'categoryId');
        }

        return Category::where('status', 1)->whereKey($id)->value('id') ?? throw new AdminError('Select an active category.', 'categoryId');
    }

    public static function save(User $actor, ?int $id, mixed $categoryId, int $status, ?UploadedFile $image): Banner
    {
        $old = $id ? (Banner::find($id) ?? throw new AdminError('Banner not found.')) : null;
        $category = self::activeCategory($categoryId);
        if (! $old && ! $image) {
            throw new AdminError('Banner image is required.', 'image');
        }
        $stored = $image ? ImageFiles::storeUpload(self::FOLDER, $image) : null;
        $status = $status === 1 ? 1 : 0;
        $before = $old ? self::audit($old, false) : null;

        try {
            $banner = DB::transaction(function () use ($old, $category, $status, $stored) {
                if (! $old) {
                    $created = SixDigitCode::create(fn (int $code) => Banner::create(['code' => $code, 'category_id' => $category, 'image' => $stored, 'sortOrder' => self::nextSortOrder(), 'status' => $status]), 'banner');
                    ImageJobs::queueUpload(self::KIND, $created->id, $stored, null);

                    return $created;
                }
                $banner = Banner::findOrFail($old->id);
                $banner->update(['category_id' => $category, 'status' => $status] + ($stored ? ['image' => $stored] : []));
                if ($stored) {
                    ImageJobs::cancelPending(self::KIND, $old->id, $old->image);
                    ImageJobs::queueUpload(self::KIND, $old->id, $stored, ImageJobs::previousDrive(self::KIND, $old));
                }

                return $banner;
            });
        } catch (Throwable $e) {
            ImageJobs::removeLocal(self::KIND, $stored);
            throw $e;
        }
        if ($old && $stored) {
            ImageJobs::removeLocal(self::KIND, $old->image);
        }
        $banner->load('category:id,name');
        $categoryName = $banner->category?->name;
        $old
            ? ActivityLogger::log('UPDATE', 'Banners', $banner->id, "Updated banner #{$banner->id} for category '{$categoryName}'", $actor->name, oldData: $before, newData: self::audit($banner), userId: $actor->id)
            : ActivityLogger::log('CREATE', 'Banners', $banner->id, "Created banner #{$banner->id} for category '{$categoryName}'", $actor->name, newData: self::audit($banner), userId: $actor->id);

        return $banner;
    }

    public static function toggle(User $actor, int $id): Banner
    {
        $banner = Banner::find($id) ?? throw new AdminError('Banner not found.');
        if ($banner->status !== 1) {
            self::activeCategory($banner->category_id);
        }
        $before = $banner->status;
        $banner->update(['status' => $before === 1 ? 0 : 1]);
        ActivityLogger::log('STATUS_CHANGE', 'Banners', $banner->id, "Changed banner #{$banner->id} status to ".($banner->status ? 'Active' : 'Inactive'), $actor->name,
            oldData: ['status' => $before], newData: ['status' => $banner->status], userId: $actor->id);

        return $banner;
    }

    public static function reorder(User $actor, int $sourceId, int $targetId): string
    {
        if ($sourceId === $targetId) {
            return 'Banner order unchanged.';
        }
        $banners = Banner::orderBy('sortOrder')->orderBy('id')->pluck('id')->all();
        $from = array_search($sourceId, $banners, true);
        $to = array_search($targetId, $banners, true);
        if ($from === false || $to === false) {
            throw new AdminError('Banner not found.');
        }
        array_splice($banners, $from, 1);
        array_splice($banners, $to, 0, [$sourceId]);
        DB::transaction(function () use ($banners) {
            foreach ($banners as $index => $bannerId) {
                Banner::whereKey($bannerId)->update(['sortOrder' => $index + 1]);
            }
        });
        ActivityLogger::log('UPDATE', 'Banners', $sourceId, 'Reordered banners.', $actor->name, newData: ['order' => $banners], userId: $actor->id);

        return 'Banner order updated successfully.';
    }

    public static function delete(User $actor, int $id): void
    {
        $banner = Banner::find($id) ?? throw new AdminError('Banner not found.');
        $old = self::audit($banner, false);
        $deletedAt = now();
        DB::transaction(function () use ($banner, $deletedAt) {
            $banner->forceFill(['deletedAt' => $deletedAt, 'status' => 0])->save();
            foreach (Banner::orderBy('sortOrder')->orderBy('id')->pluck('id') as $index => $bannerId) {
                Banner::whereKey($bannerId)->update(['sortOrder' => $index + 1]);
            }
            ImageJobs::cancelPending(self::KIND, $banner->id, $banner->image);
            ImageJobs::queueDelete(self::KIND, $banner->id, ImageJobs::previousDrive(self::KIND, $banner));
        });
        ActivityLogger::log('DELETE', 'Banners', $banner->id, "Deleted banner #{$banner->id}", $actor->name,
            oldData: $old, newData: ['deletedAt' => $deletedAt->utc()->format('Y-m-d\TH:i:s.v\Z')], userId: $actor->id);
        ImageJobs::removeLocal(self::KIND, $banner->image);
    }

    public static function bulkImages(User $actor, string $archive): array
    {
        $items = CodeImageArchive::read($archive);
        $codes = Banner::whereIn('code', array_filter(array_column($items, 'code')))->pluck('code')->all();
        $updated = 0;
        foreach ($items as $item) {
            if (! in_array($item['code'], $codes, true)) {
                continue;
            }
            $image = ImageFiles::store(self::FOLDER, $item['bytes'], $item['mime']);
            $banner = null;
            try {
                $banner = DB::transaction(function () use ($item, $image) {
                    for ($attempt = 0; $attempt < 3; $attempt++) {
                        $banner = Banner::where('code', $item['code'])->first(['id', 'image']);
                        if (! $banner) {
                            return null;
                        }
                        if (! Banner::whereKey($banner->id)->where('image', $banner->image)->update(['image' => $image])) {
                            continue;
                        }
                        ImageJobs::cancelPending(self::KIND, $banner->id, $banner->image);
                        ImageJobs::queueUpload(self::KIND, $banner->id, $image, ImageJobs::previousDrive(self::KIND, $banner));

                        return $banner;
                    }
                    throw new AdminError("Banner {$item['code']} changed during upload. Please retry.");
                });
            } finally {
                if (! $banner) {
                    ImageJobs::removeLocal(self::KIND, $image);
                }
            }
            if ($banner) {
                ImageJobs::removeLocal(self::KIND, $banner->image);
                $updated++;
            }
        }
        $skipped = count($items) - $updated;
        ActivityLogger::log('UPDATE', 'Banners', null, "Bulk uploaded banner images: {$updated} updated, {$skipped} skipped.", $actor->name,
            newData: ['total' => count($items), 'updatedCount' => $updated, 'skippedCount' => $skipped], userId: $actor->id);

        return ['updated' => $updated, 'skipped' => $skipped, 'total' => count($items), 'message' => "Bulk upload completed: {$updated} updated, {$skipped} skipped."];
    }

    private static function audit(Banner $banner, bool $withCategory = true): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
        $data = ['id' => $banner->id, 'code' => $banner->code, 'category_id' => $banner->category_id, 'image' => $banner->image, 'sortOrder' => $banner->sortOrder, 'status' => $banner->status,
            'createdAt' => $iso($banner->createdAt), 'updatedAt' => $iso($banner->updatedAt), 'deletedAt' => $iso($banner->deletedAt)];

        return $withCategory ? $data + ['category' => $banner->category ? ['id' => $banner->category->id, 'name' => $banner->category->name] : null] : $data;
    }
}
