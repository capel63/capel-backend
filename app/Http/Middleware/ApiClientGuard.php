<?php

namespace App\Http\Middleware;

use App\Support\ApiJson;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiClientGuard
{
    public static function origins(): array
    {
        $list = [];
        $urls = [config('app.url'), config('capel.website_url'), ...array_map('trim', explode(',', (string) config('capel.allowed_origins')))];
        foreach (array_filter($urls) as $url) {
            $origin = rtrim($url, '/');
            $list[] = $origin;
            if (str_starts_with($origin, 'https://')) {
                $list[] = 'http://'.substr($origin, 8);
            } elseif (str_starts_with($origin, 'http://')) {
                $list[] = 'https://'.substr($origin, 7);
            }
        }

        return array_values(array_unique($list));
    }

    public static function hostPatterns(): array
    {
        $hosts = array_filter(array_map(fn ($url) => parse_url((string) $url, PHP_URL_HOST), [...self::origins(), config('capel.api_url')]));

        return array_values(array_unique(array_map(fn ($host) => '^(www\\.)?'.preg_quote(preg_replace('/^www\\./', '', $host)).'$', $hosts)));
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return $next($request);
        }
        $path = '/'.ltrim(substr($request->path(), strlen('api')), '/');
        if ($path === '/fcm-tokens' || str_starts_with($path, '/notifications/')) {
            return $next($request);
        }
        $origins = self::origins();
        $reject = fn () => ApiJson::response(['success' => false, 'message' => 'Untrusted request origin.'], 403);
        $origin = $request->headers->get('origin');
        if ($origin !== null && $origin !== '' && ! in_array($origin, $origins, true)) {
            return $reject();
        }
        $referer = $request->headers->get('referer');
        if ($referer !== null && $referer !== '') {
            $parts = parse_url($referer);
            $port = isset($parts['port'], $parts['scheme']) && ! ($parts['port'] === 80 && strtolower($parts['scheme']) === 'http') && ! ($parts['port'] === 443 && strtolower($parts['scheme']) === 'https') ? ':'.$parts['port'] : '';
            if (! isset($parts['scheme'], $parts['host']) || ! in_array(strtolower($parts['scheme']).'://'.strtolower($parts['host']).$port, $origins, true)) {
                return $reject();
            }
        }
        if ($request->headers->get('sec-fetch-site') === 'cross-site') {
            return $reject();
        }
        $client = $request->headers->get('x-app-client');
        $mobile = str_starts_with($path, '/app/') && $client === 'Capel-Api';
        if (! in_array($request->method(), ['GET', 'HEAD'], true) && $client !== 'Capel-Web-Client' && ! $mobile) {
            return $reject();
        }

        return $next($request);
    }
}
