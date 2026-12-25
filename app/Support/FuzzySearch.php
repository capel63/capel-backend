<?php

namespace App\Support;

final class FuzzySearch
{
    private const STOP_WORDS = ['and', 'for', 'the', 'of', 'with', 'in', 'to', 'a', 'an', '&'];

    public static function tokenize(?string $text): array
    {
        $text = preg_replace("/['’]s\b/u", '', mb_strtolower((string) $text));

        return array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', $text) ?: [], fn ($word) => $word !== ''));
    }

    public static function words(string $text): array
    {
        return array_values(array_unique(array_filter(self::tokenize($text), fn ($word) => mb_strlen($word) > 1 && ! in_array($word, self::STOP_WORDS, true))));
    }

    public static function suggest(string $search, iterable $texts): ?string
    {
        $vocabulary = [];
        foreach ($texts as $text) {
            foreach (self::tokenize($text) as $word) {
                if (mb_strlen($word) >= 3) {
                    $vocabulary[$word] = true;
                }
            }
        }
        if (! $vocabulary) {
            return null;
        }
        $words = array_keys($vocabulary);
        $changed = false;

        $corrected = array_map(function (string $token) use ($words, &$changed) {
            $max = mb_strlen($token) <= 3 || preg_match('/\d/', $token) ? 0 : (mb_strlen($token) <= 5 ? 1 : 2);
            if (! $max || collect($words)->contains(fn ($word) => str_contains($word, $token))) {
                return $token;
            }
            $best = null;
            $bestDistance = $max + 1;
            foreach ($words as $word) {
                $distance = self::distance($token, $word, $max);
                if ($distance < $bestDistance || ($distance === $bestDistance && $best && mb_strlen($word) < mb_strlen($best))) {
                    $best = $word;
                    $bestDistance = $distance;
                }
            }
            if (! $best || $bestDistance > $max) {
                return $token;
            }
            $changed = true;

            return $best;
        }, self::tokenize($search));

        return $changed ? implode(' ', $corrected) : null;
    }

    private static function distance(string $a, string $b, int $max): int
    {
        $a = mb_str_split($a);
        $b = mb_str_split($b);
        if (abs(count($a) - count($b)) > $max) {
            return $max + 1;
        }
        $d = [];
        for ($i = 0; $i <= count($a); $i++) {
            $d[$i] = array_fill(0, count($b) + 1, 0);
            $d[$i][0] = $i;
        }
        for ($j = 0; $j <= count($b); $j++) {
            $d[0][$j] = $j;
        }
        for ($i = 1; $i <= count($a); $i++) {
            for ($j = 1; $j <= count($b); $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
                }
            }
        }

        return $d[count($a)][count($b)];
    }
}
