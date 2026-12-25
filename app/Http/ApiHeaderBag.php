<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class ApiHeaderBag extends ResponseHeaderBag
{
    private string $rawCacheControl = 'no-store';

    public function set(string $key, string|array|null $values, bool $replace = true): void
    {
        if (strtolower($key) === 'cache-control') {
            $this->rawCacheControl = is_array($values) ? implode(', ', $values) : (string) $values;
        }
        parent::set($key, $values, $replace);
    }

    protected function computeCacheControlValue(): string
    {
        return $this->rawCacheControl;
    }
}
