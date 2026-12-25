<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\EnsureBusinessUser;
use App\Models\SiteLogo;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Livewire::addPersistentMiddleware([EnsureBusinessUser::class, EnsureAdminUser::class]);

        config([
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:488282'],
            'livewire.temporary_file_upload.max_upload_time' => 30,
        ]);

        View::composer('components.capel-logo', fn ($view) => $view->with('logoUrl', SiteLogo::activeUrl()));
    }
}
