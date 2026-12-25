<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebsiteFaq extends CapelModel
{
    use SoftDeletes;

    public function scopePublished(Builder $query): void
    {
        $query->where('status', 1)->orderBy('sortOrder')->orderBy('id');
    }
}
