<?php

namespace App\Services\Api;

final class SeededShuffle
{
    public static function shuffle(array $items, ?string $seed): array
    {
        $next = $seed === null ? fn () => mt_rand() / (mt_getrandmax() + 1) : self::generator($seed);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = (int) floor($next() * ($i + 1));
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    public static function generator(string $seed): \Closure
    {
        $hash = 0x811c9dc5;
        $utf16 = mb_convert_encoding($seed, 'UTF-16BE', 'UTF-8');
        for ($i = 0, $length = strlen($utf16); $i < $length; $i += 2) {
            $hash = self::int32($hash ^ ((ord($utf16[$i]) << 8) | ord($utf16[$i + 1])));
            $hash = self::imul($hash, 0x01000193);
        }
        $state = $hash & 0xFFFFFFFF;

        return function () use (&$state): float {
            $state = self::int32($state);
            $state = self::int32($state + 0x6d2b79f5);
            $t = self::imul($state ^ self::urshift($state, 15), 1 | $state);
            $t = self::int32(self::int32($t + self::imul($t ^ self::urshift($t, 7), 61 | $t)) ^ $t);

            return (($t ^ self::urshift($t, 14)) & 0xFFFFFFFF) / 4294967296;
        };
    }

    private static function int32(int $value): int
    {
        $value &= 0xFFFFFFFF;

        return $value >= 0x80000000 ? $value - 0x100000000 : $value;
    }

    private static function urshift(int $value, int $bits): int
    {
        return ($value & 0xFFFFFFFF) >> $bits;
    }

    private static function imul(int $a, int $b): int
    {
        $a &= 0xFFFFFFFF;
        $b &= 0xFFFFFFFF;
        $low = ($a & 0xFFFF) * ($b & 0xFFFF);
        $mid = ((($a >> 16) & 0xFFFF) * ($b & 0xFFFF) + ($a & 0xFFFF) * (($b >> 16) & 0xFFFF)) & 0xFFFF;

        return self::int32($low + ($mid << 16));
    }
}
