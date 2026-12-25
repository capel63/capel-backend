<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'capel_language';

    public const LANGUAGES = ['en', 'gu', 'hi'];

    public function handle(Request $request, Closure $next): Response
    {
        $language = $request->cookie(self::COOKIE);
        app()->setLocale(in_array($language, self::LANGUAGES, true) ? $language : 'en');

        return $next($request);
    }
}
