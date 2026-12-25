<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyContent extends Model
{
    public const DOCUMENTS = ['privacy_policy', 'terms_conditions'];

    protected $guarded = [];

    public static function forAudience(string $audience): ?self
    {
        return static::where('audience', $audience)->orderBy('id')->first();
    }

    public static function publicFor(string $audience): array
    {
        $policy = static::forAudience('business')?->getAttributes() ?? [];

        if ($audience !== 'user') {
            return $policy;
        }

        $user = static::forAudience('user')?->getAttributes() ?? [];

        foreach (self::DOCUMENTS as $document) {
            if (! empty($user[$document])) {
                foreach (['', '_gu', '_hi', '_updated_at'] as $suffix) {
                    $policy[$document.$suffix] = $user[$document.$suffix] ?? null;
                }
                $policy['updated_at'] = $user['updated_at'] ?? null;
            }
        }

        return $policy;
    }
}
