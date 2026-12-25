<?php

namespace App\Support;

final class UnsubscribeLink
{
    public static function token(string $email): string
    {
        $signature = hash_hmac('sha256', mb_strtolower(trim($email)), 'unsubscribe:'.config('capel.jwt_secret'), true);

        return rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }

    public static function valid(string $email, mixed $token): bool
    {
        return is_string($token) && $token !== '' && config('capel.jwt_secret') !== ''
            && hash_equals(self::token($email), $token);
    }

    public static function url(string $email): string
    {
        return config('capel.website_url').'/unsubscribe?email='.rawurlencode($email).'&token='.self::token($email);
    }
}
