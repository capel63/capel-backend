<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends CapelModel
{
    use SoftDeletes;

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sortOrder');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ProductVariantValue::class)->orderBy('id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }
}
