<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends CapelModel
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'isReturnable' => 'integer',
            'returnDays' => 'integer',
            'returnHours' => 'integer',
            'offers' => 'json',
            'demoUrls' => 'json',
            'specifications' => 'json',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class)->withTrashed();
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->whereNull('product_variant_id')
            ->orderByDesc('isPrimary')
            ->orderBy('sortOrder');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }
}
