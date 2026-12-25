<?php

namespace App\Http\Middleware;

use App\Support\ApiJson;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiRequestRules
{
    public function handle(Request $request, Closure $next): Response
    {
        $bad = fn (string $message) => ApiJson::response(['success' => false, 'message' => $message], 400);
        $seen = [];
        foreach (explode('&', (string) $request->server('QUERY_STRING')) as $pair) {
            if ($pair === '') {
                continue;
            }
            $name = urldecode(explode('=', $pair, 2)[0]);
            if (str_contains($name, '[')) {
                continue;
            }
            if (isset($seen[$name])) {
                return $bad("Invalid {$name}.");
            }
            $seen[$name] = true;
        }
        foreach ($request->query() as $key => $value) {
            if (! is_string($value) || mb_strlen($value) > 500) {
                return $bad("Invalid {$key}.");
            }
        }
        foreach (['page', 'limit', 'state_id', 'user_id'] as $key) {
            if ($request->query($key) !== null && ! ApiJson::positiveId($request->query($key))) {
                return $bad("Invalid {$key}.");
            }
        }
        if ($request->query('limit') !== null && (int) $request->query('limit') > 100) {
            return $bad('Maximum page size is 100.');
        }
        if ($request->query('page') !== null && (int) $request->query('page') > 1000000) {
            return $bad('Page is too large.');
        }
        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $body = ApiJson::body($request);
            $list = ApiJson::mediaType($request) === 'application/json' && (ltrim((string) $request->getContent(), " \t\n\r")[0] ?? '') === '[';
            if ($list || ($body !== [] && array_is_list($body))) {
                return $bad('A JSON object is required.');
            }
        }

        return $next($request);
    }
}
