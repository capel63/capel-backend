<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\DeviceController;
use Illuminate\Support\Facades\Route;

Route::post('/fcm-tokens', [DeviceController::class, 'register'])->middleware('throttle:api-write');
Route::delete('/fcm-tokens', [DeviceController::class, 'remove'])->middleware('throttle:api-write');
Route::post('/notifications/stats', [ContentController::class, 'stats'])->middleware('throttle:api-write');
Route::post('/notifications/{notificationId}/stats', [ContentController::class, 'stats'])->middleware('throttle:api-write');
Route::get('/notifications/{notificationId}', [ContentController::class, 'notification']);

Route::get('/app-specifications', [ContentController::class, 'specifications']);
Route::get('/app-specifications/current', [ContentController::class, 'specifications']);

Route::prefix('app')->group(function () {
    Route::match(['get', 'post'], '/dashboard', [CatalogController::class, 'dashboard']);
    Route::match(['get', 'post'], '/categories', [CatalogController::class, 'categories']);
    Route::post('/business-referral', [DeviceController::class, 'referral'])->middleware('throttle:api-write');
    Route::get('/notifications', [ContentController::class, 'appNotifications']);
    Route::post('/products', [CatalogController::class, 'products']);
    Route::get('/filters', [CatalogController::class, 'filters']);
    Route::post('/search', [CatalogController::class, 'search']);
    Route::get('/privacy-policy', [ContentController::class, 'privacy']);
    Route::get('/terms-and-conditions', [ContentController::class, 'terms']);
    Route::get('/products/{productId}', [CatalogController::class, 'product']);
});
