<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends CapelModel
{
    use SoftDeletes;

    protected $casts = [
        'status' => 'integer',
        'privacyPolicyAccepted' => 'boolean',
        'termsConditionsAccepted' => 'boolean',
        'policyAcceptedAt' => 'datetime',
        'blockedAt' => 'datetime',
        'blockedUntil' => 'datetime',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(BusinessUser::class);
    }

    public function isActive(): bool
    {
        return $this->status === 1 && $this->deletedAt === null;
    }
}
