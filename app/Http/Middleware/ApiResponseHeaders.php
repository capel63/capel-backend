<?php

namespace App\Http\Middleware;

use App\Http\ApiHeaderBag;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiResponseHeaders
{
    private const SECURITY = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.google.com/recaptcha/ https://www.gstatic.com/recaptcha/ https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.googleadservices.com https://*.doubleclick.net https://*.adtrafficquality.google https://www.google.com https://*.gstatic.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self' https: ws: wss:; frame-src 'self' https://www.google.com/recaptcha/ https://recaptcha.google.com/recaptcha/ https://*.googlesyndication.com https://*.doubleclick.net https://*.adtrafficquality.google https://www.google.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'",
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->is('api', 'api/*') || ! str_starts_with((string) $response->headers->get('Content-Type'), 'application/json')) {
            return $this->secured($request, $response);
        }
        $headers = $response->headers->allPreserveCase();
        $cache = $response->headers->hasCacheControlDirective('public') && $response->headers->getCacheControlDirective('max-age') !== null
            ? 'public, max-age='.$response->headers->getCacheControlDirective('max-age') : 'no-store';
        $response->headers = new ApiHeaderBag();
        foreach ($headers as $name => $values) {
            if (! in_array(strtolower($name), ['cache-control', 'date', 'access-control-allow-origin', 'access-control-allow-credentials', 'vary'], true)) {
                $response->headers->set($name, $values);
            }
        }
        foreach (self::SECURITY as $name => $value) {
            $response->headers->set($name, $value);
        }
        $response->headers->set('Cache-Control', $cache);
        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $origin = (string) $request->headers->get('Origin');
        $allowed = $origin !== '' && in_array($origin, ApiClientGuard::origins(), true);
        if ($origin === '' || $allowed) {
            $response->headers->set('Vary', 'Origin');
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
        }
        if ($allowed) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
        }
        $response->headers->set('Content-Type', 'application/json; charset=utf-8');
        $body = (string) $response->getContent();
        $etag = 'W/"'.dechex(strlen($body)).'-'.substr(base64_encode(sha1($body, true)), 0, 27).'"';
        $response->headers->set('Content-Length', (string) strlen($body));
        $response->headers->set('ETag', $etag);
        if (function_exists('header_remove') && ! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $status = $response->getStatusCode();
        if (in_array($request->method(), ['GET', 'HEAD'], true) && (($status >= 200 && $status < 300) || $status === 304) && $this->fresh($request, $etag)) {
            $response->setStatusCode(304);
            $response->setContent('');
            foreach (['Content-Type', 'Content-Length', 'Transfer-Encoding'] as $header) {
                $response->headers->remove($header);
            }
        }

        return $response;
    }

    private function secured(Request $request, Response $response): Response
    {
        $html = str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
        foreach (self::SECURITY as $name => $value) {
            if ($name === 'Content-Security-Policy') {
                if (! $html) {
                    continue;
                }
                $value = str_replace("frame-src 'self'", "frame-src 'self' https://www.youtube-nocookie.com", $value);
            }
            $response->headers->set($name, $value);
        }
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }

    private function fresh(Request $request, string $etag): bool
    {
        $match = (string) $request->headers->get('If-None-Match');
        if ($match === '' || preg_match('/(?:^|,)\s*no-cache\s*(?:,|$)/', (string) $request->headers->get('Cache-Control'))) {
            return false;
        }
        if (trim($match) === '*') {
            return true;
        }
        $plain = fn (string $tag) => preg_replace('/^W\//', '', trim($tag));
        foreach (explode(',', $match) as $tag) {
            if ($plain($tag) === $plain($etag)) {
                return true;
            }
        }

        return false;
    }
}
