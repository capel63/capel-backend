<?php

namespace App\Support;

class AssetUrl
{
    public static function versioned(string $path): string
    {
        $modified = @filemtime(public_path($path));

        return $modified ? "{$path}?v={$modified}" : $path;
    }
}
