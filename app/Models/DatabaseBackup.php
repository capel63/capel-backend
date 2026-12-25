<?php

namespace App\Models;

class DatabaseBackup extends CapelModel
{
    public const UPDATED_AT = null;

    protected $casts = ['fileSize' => 'integer', 'createdAt' => 'datetime'];
}
