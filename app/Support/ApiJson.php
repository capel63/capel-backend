<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ApiJson
{
    private const TIMESTAMPS = ['createdAt', 'updatedAt', 'deletedAt'];

    public static function response(mixed $data, int $status = 200, array $headers = []): JsonResponse
    {
        return response()->json($data, $status, $headers, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public static function decimal(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = (string) $value;
        if (str_contains($text, '.')) {
            $text = rtrim(rtrim($text, '0'), '.');
        }
        $negative = str_starts_with($text, '-');
        $digits = ltrim($negative ? substr($text, 1) : $text, '0');
        if ($digits === '' || $digits[0] === '.') {
            $digits = '0'.$digits;
        }

        return $digits === '0' ? '0' : ($negative ? '-' : '').$digits;
    }

    public static function number(mixed $value): int|float|null
    {
        if ($value === null) {
            return null;
        }
        $number = (float) $value;

        return floor($number) === $number && abs($number) < 9.0e15 ? (int) $number : $number;
    }

    public static function iso(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $text = (string) $value;
        if (! preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}:\d{2})(?:\.(\d+))?/', $text, $match)) {
            return $text;
        }

        return $match[1].'T'.$match[2].'.'.str_pad(substr($match[3] ?? '', 0, 3), 3, '0').'Z';
    }

    public static function column(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public static function withoutTimestamps(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $out = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && in_array($key, self::TIMESTAMPS, true)) {
                continue;
            }
            $out[$key] = self::withoutTimestamps($item);
        }

        return $out;
    }

    public static function mediaType(Request $request): string
    {
        return strtolower(trim(explode(';', (string) $request->headers->get('Content-Type'))[0]));
    }

    public static function body(Request $request): array
    {
        $content = (string) $request->getContent();
        if ($content === '') {
            return [];
        }
        $type = self::mediaType($request);
        if ($type === 'application/json') {
            $decoded = json_decode($content, true);

            return is_array($decoded) ? $decoded : [];
        }
        if ($type !== 'application/x-www-form-urlencoded') {
            return [];
        }
        $body = [];
        foreach (array_slice(explode('&', $content), 0, 1000) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $key = urldecode($key);
            $value = urldecode($value);
            if (! array_key_exists($key, $body)) {
                $body[$key] = $value;
            } else {
                $body[$key] = [...(array) $body[$key], $value];
            }
        }

        return $body;
    }

    public static function positiveId(mixed $value): bool
    {
        $text = self::jsString($value);

        return $text !== null && (is_string($value) || is_int($value) || is_float($value)) && preg_match('/^[1-9]\d*$/', $text) === 1 && (float) $text <= 2147483647;
    }

    public static function queryId(mixed $value): bool
    {
        $text = is_int($value) || is_float($value) ? self::jsString($value) : $value;

        return is_string($text) && preg_match('/^[1-9]\d*$/', $text) === 1 && (float) $text <= 2147483647;
    }

    public static function jsString(mixed $value): ?string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            return floor($value) === $value && abs($value) < 1e21 ? sprintf('%.0f', $value) : (string) $value;
        }

        return null;
    }

    public static function jsNumber(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }
        if ($value === null) {
            return 0.0;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return 0.0;
            }

            if (preg_match('/^0x[0-9a-f]+$/i', $trimmed)) {
                return (float) hexdec(substr($trimmed, 2));
            }
            if (preg_match('/^0b[01]+$/i', $trimmed)) {
                return (float) bindec(substr($trimmed, 2));
            }
            if (preg_match('/^0o[0-7]+$/i', $trimmed)) {
                return (float) octdec(substr($trimmed, 2));
            }
            if (preg_match('/^[+-]?Infinity$/', $trimmed)) {
                return str_starts_with($trimmed, '-') ? -INF : INF;
            }

            return preg_match('/^[+-]?(\d+\.?\d*|\.\d+)(e[+-]?\d+)?$/i', $trimmed) ? (float) $trimmed : NAN;
        }

        return NAN;
    }

    public static function safeInteger(float $value): bool
    {
        return is_finite($value) && floor($value) === $value && abs($value) <= 9007199254740991;
    }
}
