<?php

namespace App\Support;

class WebImage
{
    public static function url(?string $image): ?string
    {
        return $image === null ? null : preg_replace('#^/api(?=/(?:uploads|google-drive)/)#', '', $image);
    }
}
