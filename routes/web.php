<?php

use App\Livewire\Pages\AboutUs;
use App\Livewire\Pages\ContactUs;
use App\Livewire\Pages\Home;
use App\Livewire\Pages\LegalPage;
use App\Livewire\Pages\NotFound;
use App\Livewire\Pages\ProductView;
use App\Livewire\Pages\ServerError;
use App\Livewire\Pages\Unsubscribe;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class);
Route::livewire('/about-us', AboutUs::class);
Route::livewire('/contact-us', ContactUs::class);
Route::livewire('/unsubscribe', Unsubscribe::class);
Route::livewire('/policies', LegalPage::class);
Route::livewire('/privacy-policy', LegalPage::class)->defaults('page', 'privacy');
Route::livewire('/terms-and-conditions', LegalPage::class)->defaults('page', 'terms');
Route::livewire('/product/{id}', ProductView::class);
Route::livewire('/500', ServerError::class);
Route::livewire('/error', ServerError::class);
Route::livewire('/404', NotFound::class);
