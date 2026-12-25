<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessVariation extends CapelModel
{
    use SoftDeletes;

    protected $casts = ['status' => 'integer', 'category_id' => 'integer'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function values(): HasMany
    {
        return $this->hasMany(BusinessVariationValue::class, 'variation_id')->orderBy('id');
    }
}
