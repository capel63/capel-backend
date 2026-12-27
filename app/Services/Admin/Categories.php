<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\SixDigitCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class Categories
{
    public const SORTS = ['id', 'code', 'name', 'status', 'createdAt', 'updatedAt'];

    private const FOLDER = 'categories';

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $query = Category::query()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.addcslashes($search, '\\%_').'%');
                SixDigitCode::orWhereMatches($q, $search);
            }));
        $total = (clone $query)->count();
        $rows = $query->withCount(['subcategories', 'products'])
            ->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'id', $direction === 'asc' ? 'asc' : 'desc')
            ->forPage($page, $perPage)->get();
        $groups = Category::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function options(): array
    {
        return Category::where('status', 1)->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function find(int $id): Category
    {
        return Category::find($id) ?? throw new AdminError('Category not found');
    }

    public static function save(User $actor, ?int $id, string $name, int $status, ?UploadedFile $image): Category
    {
        $old = $id ? self::find($id) : null;
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new AdminError('Category name must contain 2 to 100 characters.', 'name');
        }
        if (! $image && ! $old?->image) {
            throw new AdminError('Category image is required.', 'image');
        }
        $stored = $image ? ImageFiles::storeUpload(self::FOLDER, $image) : null;
        $status = $status === 1 ? 1 : 0;

        try {
            $category = DB::transaction(function () use ($old, $name, $status, $stored) {
                if (! $old) {
                    $created = SixDigitCode::create(fn (int $code) => Category::create(['code' => $code, 'name' => $name, 'status' => $status, 'image' => $stored]), 'category');
                    ImageJobs::queueUpload('category', $created->id, $stored, null);

                    return $created;
                }
                $category = Category::findOrFail($old->id);
                $category->update(['name' => $name, 'status' => $status] + ($stored ? ['image' => $stored] : []));
                if ($stored) {
                    ImageJobs::cancelPending('category', $old->id, $old->image);
                    ImageJobs::queueUpload('category', $old->id, $stored, ImageJobs::previousDrive('category', $old));
                }

                return $category;
            });
        } catch (Throwable $e) {
            ImageFiles::remove($stored, self::FOLDER);
            throw $e;
        }

        if ($old) {
            if ($stored) {
                ImageFiles::remove($old->image, self::FOLDER);
            }
            ActivityLogger::log('UPDATE', 'Categories', $category->id, "Updated category '{$category->name}'", $actor->name,
                oldData: self::audit($old), newData: self::audit($category), userId: $actor->id);
        } else {
            ActivityLogger::log('CREATE', 'Categories', $category->id, "Created category '{$category->name}'", $actor->name,
                newData: self::audit($category), userId: $actor->id);
        }

        return $category;
    }

    public static function toggle(User $actor, int $id): Category
    {
        $category = self::find($id);

        return self::changeStatus($actor, $category, $category->status === 1 ? 0 : 1);
    }

    public static function setStatus(User $actor, array $ids, int $status): int
    {
        return DB::transaction(fn () => Category::whereKey($ids)->where('status', '!=', $status)->lockForUpdate()->get()
            ->each(fn (Category $category) => self::changeStatus($actor, $category, $status))->count());
    }

    private static function changeStatus(User $actor, Category $category, int $status): Category
    {
        $before = $category->status === 1 ? 'Active' : 'Inactive';
        $category->update(['status' => $status]);
        $after = $category->status === 1 ? 'Active' : 'Inactive';
        ActivityLogger::log('STATUS_CHANGE', 'Categories', $category->id, "Changed status of category '{$category->name}' to {$after}", $actor->name,
            oldData: ['status' => $before], newData: ['status' => $after], userId: $actor->id);

        return $category;
    }

    public static function blocker(Category $category): ?array
    {
        $subcategories = Subcategory::where('category_id', $category->id)->count();
        if ($subcategories > 0) {
            return ['subcategories', $subcategories];
        }
        $products = Product::where('category_id', $category->id)->count();

        return $products > 0 ? ['products', $products] : null;
    }

    public static function delete(User $actor, int $id): Category
    {
        $category = self::find($id);
        [$kind, $count] = self::blocker($category) ?? [null, 0];
        if ($kind === 'subcategories') {
            throw new AdminError("Cannot delete category '{$category->name}' because it has {$count} active subcategory(ies). Please delete or reassign them first.");
        }
        if ($kind === 'products') {
            throw new AdminError("Cannot delete category '{$category->name}' because it is in use by {$count} active product(s). Please delete or reassign them first.");
        }
        $old = self::audit($category, false);
        $deletedAt = now();
        DB::transaction(function () use ($category, $deletedAt) {
            $category->forceFill(['deletedAt' => $deletedAt, 'status' => 0])->save();
            ImageJobs::cancelPending('category', $category->id, $category->image);
            ImageJobs::queueDelete('category', $category->id, ImageJobs::previousDrive('category', $category));
        });
        ImageFiles::remove($category->image, self::FOLDER);
        ActivityLogger::log('DELETE', 'Categories', $category->id, "Deleted category '{$category->name}'", $actor->name,
            oldData: $old, newData: ['deleted' => true, 'deletedAt' => $deletedAt->utc()->format('Y-m-d\TH:i:s.v\Z')], userId: $actor->id);

        return $category;
    }

    public static function bulkImages(User $actor, string $archive): array
    {
        $items = CodeImageArchive::read($archive);
        $updated = 0;
        foreach ($items as $item) {
            if ($item['code'] !== null && self::replaceImage($item)) {
                $updated++;
            }
        }
        $skipped = count($items) - $updated;
        ActivityLogger::log('UPDATE', 'Categories', null, "Bulk uploaded category images: {$updated} updated, {$skipped} skipped.", $actor->name,
            newData: ['total' => count($items), 'updatedCount' => $updated, 'skippedCount' => $skipped], userId: $actor->id);

        return ['updated' => $updated, 'skipped' => $skipped, 'total' => count($items), 'message' => "Bulk upload completed: {$updated} updated, {$skipped} skipped."];
    }

    private static function replaceImage(array $item): bool
    {
        $image = null;
        $replaced = null;
        try {
            $replaced = DB::transaction(function () use ($item, &$image) {
                for ($attempt = 0; $attempt < 3; $attempt++) {
                    $category = Category::where('code', $item['code'])->first(['id', 'image']);
                    if (! $category) {
                        return null;
                    }
                    $image ??= ImageFiles::store(self::FOLDER, $item['bytes'], $item['mime']);
                    if (! Category::whereKey($category->id)->where('image', $category->image)->update(['image' => $image])) {
                        continue;
                    }
                    ImageJobs::cancelPending('category', $category->id, $category->image);
                    ImageJobs::queueUpload('category', $category->id, $image, ImageJobs::previousDrive('category', $category));

                    return $category;
                }
                throw new AdminError("Category {$item['code']} changed during upload. Please retry.");
            });
        } finally {
            ImageFiles::remove($replaced ? $replaced->image : $image, self::FOLDER);
        }

        return (bool) $replaced;
    }

    private static function audit(Category $category, bool $statusLabel = true): array
    {
        $iso = fn ($date) => $date?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');

        return [
            'id' => $category->id, 'code' => $category->code, 'name' => $category->name, 'image' => $category->image,
            'status' => $statusLabel ? ($category->status === 1 ? 'Active' : 'Inactive') : $category->status,
            'createdAt' => $iso($category->createdAt), 'updatedAt' => $iso($category->updatedAt), 'deletedAt' => $iso($category->deletedAt),
        ];
    }
}
