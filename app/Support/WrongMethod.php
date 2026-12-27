<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class WrongMethod
{
    public static function redirect(Request $request): ?RedirectResponse
    {
        if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
            return null;
        }
        if (! $request->isMethodSafe()) {
            return self::opens($request->getRequestUri()) ? redirect($request->getRequestUri(), 303) : null;
        }

        return redirect(match (true) {
            $request->is('admin/logout') => '/admin/login',
            $request->is('business/logout') => '/business/login',
            default => self::previousPage($request) ?? '/',
        });
    }

    private static function previousPage(Request $request): ?string
    {
        $parts = parse_url((string) $request->headers->get('referer'));
        $origin = ($parts['scheme'] ?? '').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ':'.$parts['port'] : '');
        if ($origin !== $request->getSchemeAndHttpHost()) {
            return null;
        }
        $page = '/'.ltrim($parts['path'] ?? '', '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

        return self::opens($page) ? $page : null;
    }

    private static function opens(string $uri): bool
    {
        try {
            Route::getRoutes()->match(Request::create($uri));

            return true;
        } catch (HttpExceptionInterface) {
            return false;
        }
    }
}
