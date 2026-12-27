<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\EnsureBusinessUser;
use App\Models\SiteLogo;
use App\Support\ApiJson;
use App\Support\ViewFinder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('view.finder', fn ($app) => new ViewFinder($app['files'], $app['config']['view.paths']));
    }

    public function boot(): void
    {
        Livewire::addPersistentMiddleware([EnsureBusinessUser::class, EnsureAdminUser::class]);

        config([
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:488282'],
            'livewire.temporary_file_upload.max_upload_time' => 30,
        ]);

        $isImage = fn (Request $request) => $request->is('api/google-drive/*', 'api/uploads/*');
        $perIp = fn (string $name, int $perMinute) => RateLimiter::for($name, fn (Request $request) => Limit::perMinute($isImage($request) ? 3000 : $perMinute)
            ->by(($isImage($request) ? 'image' : $name).':'.$request->ip())
            ->response(fn ($request, array $headers) => ApiJson::response(['success' => false, 'status' => false, 'message' => 'Too many requests. Please try again later.'], 429, $headers)));
        $perIp('api', 300);
        $perIp('api-write', 60);

        View::composer('components.capel-logo', fn ($view) => $view->with('logoUrl', SiteLogo::activeUrl()));
    }
}
