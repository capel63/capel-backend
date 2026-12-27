<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

class Subcategories
{
    public const SORTS = ['id', 'name', 'status', 'category_id', 'createdAt', 'updatedAt'];

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $query = Subcategory::query()
            ->when($status === 'active', fn ($q) => $q->where('status', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhereHas('category', fn ($q) => $q->where('name', 'like', $like))));
        $total = (clone $query)->count();
        $rows = $query->with(['category' => fn ($q) => $q->withTrashed()->select('id', 'name', 'status')])->withCount('products')
            ->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'id', $direction === 'asc' ? 'asc' : 'desc')
            ->forPage($page, $perPage)->get();
        $groups = Subcategory::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $rows,
            'total' => $total,
            'counts' => ['all' => (int) $groups->sum(), 'active' => (int) ($groups[1] ?? 0), 'inactive' => (int) ($groups[0] ?? 0)],
        ];
    }

    public static function find(int $id): Subcategory
    {
        return Subcategory::with(['category' => fn ($q) => $q->withTrashed()])->find($id) ?? throw new AdminError('Subcategory not found');
    }

    public static function save(User $actor, ?int $id, string $name, ?int $categoryId, int $status): Subcategory
    {
        $old = $id ? self::find($id) : null;
        $name = trim($name);
        if ($name === '') {
            throw new AdminError('Subcategory name is required', 'name');
        }
        if (mb_strlen($name) < 2) {
            throw new AdminError('Subcategory name must be at least 2 characters long', 'name');
        }
        if (mb_strlen($name) > 100) {
            throw new AdminError('Subcategory name cannot exceed 100 characters', 'name');
        }
        if (! $categoryId) {
            throw new AdminError('Please select a valid parent category', 'categoryId');
        }
        $category = Category::find($categoryId) ?? throw new AdminError($old ? 'Selected parent category does not exist' : 'Selected category does not exist', 'categoryId');
        $duplicate = Subcategory::where('category_id', $category->id)->where('name', $name)->when($old, fn ($q) => $q->whereKeyNot($old->id))->exists();
        if ($duplicate) {
            throw new AdminError($old ? "Another subcategory with this name already exists in category '{$category->name}'" : "A subcategory with this name already exists in category '{$category->name}'", 'name');
        }
        $status = $status === 1 ? 1 : 0;
        $audit = fn (Subcategory $item, ?string $categoryName) => ['id' => $item->id, 'name' => $item->name, 'category_id' => $item->category_id, 'category_name' => $categoryName, 'status' => $item->status === 1 ? 'Active' : 'Inactive'];

        if (! $old) {
            $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => $name, 'status' => $status]);
            ActivityLogger::log('CREATE', 'Subcategories', $subcategory->id, "Created subcategory '{$subcategory->name}' in category '{$category->name}'", $actor->name,
                newData: $audit($subcategory, $category->name), userId: $actor->id);

            return $subcategory;
        }
        $before = $audit($old, $old->category?->name);
        $old->update(['name' => $name, 'category_id' => $category->id, 'status' => $status]);
        ActivityLogger::log('UPDATE', 'Subcategories', $old->id, "Updated subcategory '{$old->name}' in category '{$category->name}'", $actor->name,
            oldData: $before, newData: $audit($old, $category->name), userId: $actor->id);

        return $old;
    }

    public static function toggle(User $actor, int $id): Subcategory
    {
        $subcategory = self::find($id);

        return self::changeStatus($actor, $subcategory, $subcategory->status === 1 ? 0 : 1);
    }

    public static function setStatus(User $actor, array $ids, int $status): int
    {
        return DB::transaction(fn () => Subcategory::whereKey($ids)->where('status', '!=', $status)->lockForUpdate()->get()
            ->each(fn (Subcategory $subcategory) => self::changeStatus($actor, $subcategory, $status))->count());
    }

    private static function changeStatus(User $actor, Subcategory $subcategory, int $status): Subcategory
    {
        $before = $subcategory->status === 1 ? 'Active' : 'Inactive';
        $subcategory->update(['status' => $status]);
        $after = $subcategory->status === 1 ? 'Active' : 'Inactive';
        ActivityLogger::log('STATUS_CHANGE', 'Subcategories', $subcategory->id, "Changed status of subcategory '{$subcategory->name}' to {$after}", $actor->name,
            oldData: ['id' => $subcategory->id, 'name' => $subcategory->name, 'status' => $before],
            newData: ['id' => $subcategory->id, 'name' => $subcategory->name, 'status' => $after], userId: $actor->id);

        return $subcategory;
    }

    public static function productCount(int $id): int
    {
        return Product::where('subcategory_id', $id)->count();
    }

    public static function delete(User $actor, int $id): Subcategory
    {
        $subcategory = self::find($id);
        $products = self::productCount($subcategory->id);
        if ($products > 0) {
            throw new AdminError("Cannot delete subcategory '{$subcategory->name}' because it is in use by {$products} active product(s). Please delete or reassign them first.");
        }
        $deletedAt = now();
        $subcategory->forceFill(['deletedAt' => $deletedAt])->save();
        $categoryName = $subcategory->category?->name;
        ActivityLogger::log('DELETE', 'Subcategories', $subcategory->id, "Deleted subcategory '{$subcategory->name}' from category '".($categoryName ?? 'Unassigned')."'", $actor->name,
            oldData: ['id' => $subcategory->id, 'name' => $subcategory->name, 'category_id' => $subcategory->category_id, 'category_name' => $categoryName, 'status' => $subcategory->status === 1 ? 'Active' : 'Inactive'],
            newData: ['deleted' => true, 'deletedAt' => $deletedAt->utc()->format('Y-m-d\TH:i:s.v\Z')], userId: $actor->id);

        return $subcategory;
    }
}
