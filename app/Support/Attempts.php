<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

final class Attempts
{
    public const MESSAGE = 'Too many attempts. Please try again later.';

    public static function tooMany(string $action, string $email, int $max = 3, int $ipMax = 10, int $minutes = 15): bool
    {
        $ip = (string) request()->ip();
        $limits = [
            hash('sha256', "$action:ip:$ip") => $ipMax,
            hash('sha256', "$action:$ip:".mb_strtolower(trim($email))) => $max,
        ];

        foreach ($limits as $key => $cap) {
            if (RateLimiter::tooManyAttempts($key, $cap)) {
                return true;
            }
            RateLimiter::hit($key, $minutes * 60);
        }

        return false;
    }
}
