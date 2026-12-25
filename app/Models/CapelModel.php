<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class CapelModel extends Model
{
    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const DELETED_AT = 'deletedAt';

    protected $guarded = [];
}
