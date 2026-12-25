<?php

namespace App\Models;

class ActivityLog extends CapelModel
{
    public const UPDATED_AT = null;

    protected $casts = ['old_data' => 'array', 'new_data' => 'array'];
}
