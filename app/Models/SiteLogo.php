<?php

namespace App\Models;

use App\Support\WebImage;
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

            return static::urlFor($image);
        });
    }

    public static function urlFor(?string $image): string
    {
        $image = trim((string) $image);
        if (preg_match('#^/(?:api/)?uploads/(logos/[^/?\#]+)$#i', $image, $match)) {
            return is_file(config('capel.uploads_path').DIRECTORY_SEPARATOR.rawurldecode($match[1])) ? WebImage::url($image) : config('capel.default_logo');
        }

        return str_starts_with($image, '/assets/') ? $image : config('capel.default_logo');
    }
}
