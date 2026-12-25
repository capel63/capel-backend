<?php

namespace App\Support;

use App\Services\Admin\AdminError;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;

final class SixDigitCode
{
    public static function create(Closure $create, string $label): mixed
    {
        $start = now()->getTimestampMs() % 900000;
        for ($offset = 0; $offset < 128; $offset++) {
            try {
                return $create(100000 + ($start + $offset) % 900000);
            } catch (UniqueConstraintViolationException $e) {
                if (! str_contains($e->getMessage(), 'code')) {
                    throw $e;
                }
            }
        }

        throw new AdminError("Unable to allocate a unique {$label} code. Please try again.");
    }

    public static function orWhereMatches(Builder $query, string $term, string $column = 'code'): void
    {
        if (! preg_match('/^[1-9]\d{0,5}$/', $term)) {
            return;
        }
        $code = (int) $term;
        if (strlen($term) === 6) {
            $query->orWhere($column, $code);

            return;
        }
        $scale = 10 ** (6 - strlen($term));
        $query->orWhere(fn ($q) => $q->where($column, '>=', $code * $scale)->where($column, '<', ($code + 1) * $scale));
    }
}
