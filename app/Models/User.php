<?php

namespace App\Models;

use App\Services\GoogleDrive\TokenCipher;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends CapelModel implements AuthenticatableContract
{
    use Authenticatable, SoftDeletes;

    public const SUPER_ADMIN_ROLE = 1;

    protected $hidden = ['password', 'twoFactorSecret', 'twoFactorTempSecret', 'twoFactorRecoveryCodes'];

    protected $casts = [
        'status' => 'integer',
        'role_id' => 'integer',
        'tokenVersion' => 'integer',
        'twoFactorEnabled' => 'boolean',
        'twoFactorRecoveryCodes' => 'array',
        'twoFactorActivatedAt' => 'datetime',
        'twoFactorLastStep' => 'integer',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class)->withTrashed();
    }

    protected function twoFactorSecret(): Attribute
    {
        return self::encryptedSecret();
    }

    protected function twoFactorTempSecret(): Attribute
    {
        return self::encryptedSecret();
    }

    private static function encryptedSecret(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value && str_contains($value, '.') ? TokenCipher::fromConfig()->decrypt($value) : $value,
            set: fn (?string $value) => $value ? TokenCipher::fromConfig()->encrypt($value) : $value,
        );
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function isActive(): bool
    {
        return $this->status === 1 && $this->deletedAt === null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role_id === self::SUPER_ADMIN_ROLE;
    }

    public function canUsePanel(): bool
    {
        return $this->isActive() && $this->role?->isActive() && $this->twoFactorEnabled;
    }

    public function permissions(): array
    {
        return once(fn () => $this->isSuperAdmin()
            ? Permission::orderBy('id')->pluck('name')->all()
            : ($this->role?->permissionNames() ?? []));
    }

    public function can($abilities, $arguments = []): bool
    {
        return $this->isSuperAdmin() || collect((array) $abilities)->contains(fn ($name) => in_array($name, $this->permissions(), true));
    }

    public function unusedRecoveryCodes(): int
    {
        return collect($this->twoFactorRecoveryCodes ?? [])->filter(fn ($code) => is_array($code) && empty($code['usedAt']))->count();
    }
}
