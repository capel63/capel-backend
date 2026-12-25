<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class SiteLogo extends CapelModel
{
    use SoftDeletes;

    public static function activeUrl(): string
    {
        return once(function () {
            $image = trim((string) static::where('status', 1)
                ->orderByDesc('updatedAt')
                ->orderByDesc('id')
                ->value('image'));

            return preg_match('#^/(?:api/)?uploads/logos/[^/?\#]+$#i', $image) || str_starts_with($image, '/assets/')
                ? $image
                : config('capel.default_logo');
        });
    }
}
