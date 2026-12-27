<?php

use App\Http\Controllers\GoogleDriveImageController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/google-drive/{type}-images/{fileId}', GoogleDriveImageController::class)
    ->whereIn('type', GoogleDriveImageController::TYPES);

Route::get('/api/google-drive/{type}-images/{fileId}', GoogleDriveImageController::class)
    ->whereIn('type', GoogleDriveImageController::TYPES);

Route::get('/api/uploads/{path}', UploadController::class)->where('path', '.*');
