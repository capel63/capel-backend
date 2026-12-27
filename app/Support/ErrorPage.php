<?php

namespace App\Support;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ErrorPage
{
    public static function replace(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();
        if (config('app.debug') || ! in_array($status, [404, 500], true) || $e instanceof HttpResponseException || $request->expectsJson() || $request->is('api', 'api/*')) {
            return $response;
        }

        return rescue(fn () => (new SetLocale)->handle($request, fn () => response()->view("error-pages.{$status}", status: $status)), $response);
    }
}
