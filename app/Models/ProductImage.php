<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class ProductImage extends CapelModel
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'isPrimary' => 'integer',
        ];
    }
}
