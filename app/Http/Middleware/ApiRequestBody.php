<?php

namespace App\Http\Middleware;

use App\Support\ApiJson;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiRequestBody
{
    public function handle(Request $request, Closure $next): Response
    {
        $type = ApiJson::mediaType($request);
        if (in_array($type, ['application/json', 'application/x-www-form-urlencoded'], true)) {
            $content = (string) $request->getContent();
            if (strlen($content) > 32 * 1024) {
                return ApiJson::response(['success' => false, 'message' => 'Request is too large.'], 413);
            }
            if ($type === 'application/json' && $content !== '') {
                $decoded = json_decode($content, true);
                if (! in_array(ltrim($content, " \t\n\r")[0] ?? '', ['{', '['], true) || json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                    return ApiJson::response(['success' => false, 'message' => 'Invalid request.'], 400);
                }
            }
        }

        return $next($request);
    }
}
