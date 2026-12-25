<?php

namespace App\Models;

class Setting extends CapelModel
{
    public static function valueOf(string $key): ?string
    {
        return static::where('key', $key)->value('value');
    }
}
