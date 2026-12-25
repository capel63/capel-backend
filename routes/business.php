<?php

use App\Livewire\Business;
use App\Services\Business\SignIn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/business', '/business/login');
Route::middleware('business.guest')->group(function () {
    Route::livewire('/business/login', Business\Auth\Login::class);
    Route::livewire('/business/verify-otp', Business\Auth\VerifyOtp::class);
    Route::livewire('/business/register', Business\Auth\Register::class);
});
Route::post('/business/logout', function (SignIn $signIn) {
    $signIn->signOut(Auth::guard('business')->user());

    return redirect('/business/login');
})->middleware('business.auth');

Route::middleware('business.auth')->prefix('businesses/{business}')->whereNumber('business')->group(function () {
    Route::redirect('/', '/businesses/{business}/dashboard');
    Route::livewire('/dashboard', Business\Dashboard::class);
    Route::livewire('/variations', Business\Variations::class)->middleware('business.auth:variations.read');
    Route::livewire('/products', Business\Products::class)->middleware('business.auth:products.read');
    Route::livewire('/products/add', Business\ProductForm::class)->middleware('business.auth:products.create');
    Route::livewire('/products/{productId}/edit', Business\ProductForm::class)->middleware('business.auth:products.update');
    Route::livewire('/products/{productId}', Business\ProductView::class)->middleware('business.auth:products.read');
    Route::livewire('/products/{productId}/view', Business\ProductView::class)->middleware('business.auth:products.read');
});
