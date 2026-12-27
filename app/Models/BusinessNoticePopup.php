<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessNoticePopup extends CapelModel
{
    use SoftDeletes;

    protected $casts = ['status' => 'integer'];

    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'business_notice_popup_businesses', 'popup_id', 'business_id');
    }

    public function scopeShownTo(Builder $query, int $businessId): void
    {
        $query->where('status', 1)->whereHas('businesses', fn ($q) => $q->whereKey($businessId))->orderByDesc('id');
    }
}
