<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Role extends CapelModel
{
    use SoftDeletes;

    protected $casts = ['status' => 'integer'];

    public function isActive(): bool
    {
        return $this->status === 1 && $this->deletedAt === null;
    }

    public function permissionNames(): array
    {
        return DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $this->id)
            ->pluck('permissions.name')
            ->all();
    }
}
