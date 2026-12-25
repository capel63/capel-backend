<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessLoginChallenge extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $guarded = [];

    protected $casts = [
        'verified' => 'boolean',
        'attempts' => 'integer',
        'expiresAt' => 'datetime',
    ];
}
