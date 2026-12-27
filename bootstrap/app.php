<?php

use App\Http\Middleware\ApiClientGuard;
use App\Http\Middleware\ApiRequestBody;
use App\Http\Middleware\ApiRequestRules;
use App\Http\Middleware\ApiResponseHeaders;
use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\EnsureBusinessUser;
use App\Http\Middleware\RedirectSignedInAdmin;
use App\Http\Middleware\RedirectSignedInBusinessUser;
use App\Http\Middleware\SetLocale;
use App\Support\ApiJson;
use App\Support\ErrorPage;
use App\Support\WrongMethod;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/business.php', __DIR__.'/../routes/admin.php'],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/media.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: [SetLocale::COOKIE]);
        $middleware->web(append: [SetLocale::class]);
        $middleware->api(prepend: [ApiRequestBody::class, ApiClientGuard::class, ApiRequestRules::class]);
        $middleware->throttleApi('api');
        $middleware->trustHosts(at: fn () => ApiClientGuard::hostPatterns(), subdomains: false);
        $middleware->append(ApiResponseHeaders::class);
        $middleware->convertEmptyStringsToNull(except: [fn (Request $request) => $request->is('api', 'api/*')]);
        $middleware->trimStrings(except: [fn (Request $request) => $request->is('api', 'api/*')]);
        $middleware->alias([
            'business.auth' => EnsureBusinessUser::class,
            'business.guest' => RedirectSignedInBusinessUser::class,
            'admin.auth' => EnsureAdminUser::class,
            'admin.guest' => RedirectSignedInAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api', 'api/*')) {
                return $e instanceof MethodNotAllowedHttpException ? WrongMethod::redirect($request) : null;
            }
            if ($e instanceof HttpResponseException) {
                return $e->getResponse();
            }
            if ($e instanceof NotFoundHttpException || $e instanceof MethodNotAllowedHttpException) {
                return ApiJson::response(['success' => false, 'message' => 'Not Found - '.$request->getRequestUri()], 404);
            }
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            return ApiJson::response(['success' => false, 'message' => $status >= 500 ? 'Internal Server Error' : ($status === 413 ? 'Request is too large.' : ($status === 400 ? 'Invalid request.' : ($e->getMessage() ?: 'Request failed.')))], $status);
        });
        $exceptions->respond(ErrorPage::replace(...));
    })->create();
