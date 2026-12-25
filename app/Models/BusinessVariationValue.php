<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessVariationValue extends CapelModel
{
    use SoftDeletes;

    public function variation(): BelongsTo
    {
        return $this->belongsTo(BusinessVariation::class, 'variation_id');
    }
}
