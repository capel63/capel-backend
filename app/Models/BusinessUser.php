<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessUser extends CapelModel implements AuthenticatableContract
{
    use Authenticatable, SoftDeletes;

    public const ROLES = ['Business', 'Business Owner'];

    public const PERMISSIONS = [
        'products.read', 'products.create', 'products.update', 'products.delete', 'products.bulk_image_upload',
        'variations.read', 'variations.create', 'variations.update', 'variations.delete',
    ];

    protected $casts = [
        'status' => 'integer',
        'tokenVersion' => 'integer',
        'privacyPolicyAccepted' => 'boolean',
        'termsConditionsAccepted' => 'boolean',
        'policyAcceptedAt' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class)->withTrashed();
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function canUsePanel(): bool
    {
        return $this->status === 1 && $this->deletedAt === null
            && $this->business?->isActive()
            && $this->role?->isActive() && in_array($this->role->name, self::ROLES, true);
    }

    public function permissions(): array
    {
        return once(fn () => array_values(array_intersect(self::PERMISSIONS, $this->role?->permissionNames() ?? [])));
    }

    public function can($abilities, $arguments = []): bool
    {
        return collect((array) $abilities)->contains(fn ($name) => in_array($name, $this->permissions(), true));
    }
}
