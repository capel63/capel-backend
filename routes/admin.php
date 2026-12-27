<?php

use App\Http\Controllers\Admin\GoogleDriveCallbackController;
use App\Livewire\Admin;
use App\Livewire\Business;
use App\Services\Admin\SignIn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin', '/admin/login');
Route::middleware('admin.guest')->group(function () {
    Route::livewire('/admin/login', Admin\Auth\Login::class);
    Route::livewire('/admin/setup-2fa', Admin\Auth\SetupTwoFactor::class);
    Route::livewire('/admin/verify-2fa', Admin\Auth\VerifyTwoFactor::class);
});
Route::post('/admin/logout', function (SignIn $signIn) {
    $signIn->signOut(Auth::guard('admin')->user());

    return redirect('/admin/login');
})->middleware('admin.auth');

Route::middleware('admin.auth')->prefix('admin')->group(function () {
    Route::livewire('/dashboard', Admin\Dashboard::class);
    Route::livewire('/users', Admin\Users::class)->middleware('admin.auth:users.read');
    Route::livewire('/roles', Admin\Roles::class)->middleware('admin.auth:roles.read');
    Route::livewire('/categories', Admin\Categories::class)->middleware('admin.auth:categories.read');
    Route::livewire('/subcategories', Admin\Subcategories::class)->middleware('admin.auth:subcategories.read');
    Route::livewire('/states', Admin\States::class)->middleware('admin.auth:states.read');
    Route::livewire('/states/add', Admin\StateForm::class)->middleware(['admin.auth:states.read', 'admin.auth:states.create']);
    Route::livewire('/states/{id}/edit', Admin\StateForm::class)->middleware(['admin.auth:states.read', 'admin.auth:states.update']);
    Route::livewire('/delivery-ranges', Admin\DeliveryRanges::class)->middleware('admin.auth:delivery_ranges.read');
    Route::livewire('/banners', Admin\Banners::class)->middleware('admin.auth:banners.read');
    Route::livewire('/slider', Admin\Slider::class)->middleware('admin.auth:top_offers.read');
    Route::livewire('/policy-content', Admin\PolicyContent::class)->middleware('admin.auth:policy_content.read');
    Route::livewire('/contact-messages', Admin\ContactMessages::class)->middleware('admin.auth:contact_messages.read');
    Route::livewire('/contact-messages/{id}', Admin\ContactMessageDetail::class)->middleware('admin.auth:contact_messages.read');
    Route::livewire('/subscribers', Admin\Subscribers::class)->middleware('admin.auth:subscribers.read');
    Route::livewire('/campaigns', Admin\Campaigns::class)->middleware('admin.auth:subscribers.read');
    Route::livewire('/campaigns/new', Admin\SendCampaign::class)->middleware(['admin.auth:subscribers.read', 'admin.auth:subscribers.campaign']);
    Route::livewire('/campaigns/{id}', Admin\CampaignDetail::class)->middleware('admin.auth:subscribers.read');
    Route::livewire('/registered-devices', Admin\RegisteredDevices::class)->middleware('admin.auth:fcm_tokens.read');
    Route::livewire('/notifications', Admin\Notifications::class)->middleware('admin.auth:notifications.read');
    Route::livewire('/notifications/add', Admin\NotificationForm::class)->middleware(['admin.auth:notifications.read', 'admin.auth:notifications.create']);
    Route::livewire('/notifications/{notificationId}/edit', Admin\NotificationForm::class)->whereNumber('notificationId')->middleware(['admin.auth:notifications.read', 'admin.auth:notifications.update,notifications.send,notifications.schedule']);
    Route::livewire('/notifications/{notificationId}/view', Admin\NotificationForm::class)->whereNumber('notificationId')->defaults('viewOnly', true)->middleware('admin.auth:notifications.read');
    Route::livewire('/notifications/{notificationId}', Admin\NotificationForm::class)->whereNumber('notificationId')->defaults('viewOnly', true)->middleware('admin.auth:notifications.read');
    Route::livewire('/settings/system', Admin\SystemSettings::class)->middleware('admin.auth:super');
    Route::livewire('/settings/system/website-faqs', Admin\WebsiteFaqs::class)->middleware('admin.auth:super');
    Route::livewire('/settings/system/business-notice-popups', Admin\BusinessNoticePopups::class)->middleware('admin.auth:super');
    Route::livewire('/settings/system/logos', Admin\SiteLogos::class)->middleware('admin.auth:super');
    Route::livewire('/settings/system/app-specifications', Admin\AppSpecifications::class)->middleware('admin.auth:super');
    Route::livewire('/settings/google-drive', Admin\GoogleDriveSettings::class)->middleware('admin.auth:google_drive.read');
    Route::get('/google-drive/callback', GoogleDriveCallbackController::class)->middleware('admin.auth:google_drive.connect');
    Route::livewire('/settings/database-backup', Admin\DatabaseBackupSettings::class)->middleware('admin.auth:database_backup.read,google_drive.read');
    Route::livewire('/activities', Admin\Activities::class)->middleware('admin.auth:activities.read');
    Route::livewire('/activities/{id}', Admin\ActivityDetail::class)->middleware('admin.auth:activities.read');
    Route::livewire('/businesses', Admin\Businesses::class)->middleware('admin.auth:businesses.read');
    Route::prefix('businesses/{business}')->whereNumber('business')->group(function () {
        Route::redirect('/', '/admin/businesses/{business}/dashboard');
        Route::livewire('/dashboard', Business\Dashboard::class)->middleware('admin.auth:businesses.read');
        Route::livewire('/variations', Business\Variations::class)->middleware('admin.auth:variations.read');
        Route::livewire('/products', Business\Products::class)->middleware('admin.auth:products.read');
        Route::livewire('/products/add', Business\ProductForm::class)->middleware('admin.auth:products.create');
        Route::livewire('/products/{productId}/edit', Business\ProductForm::class)->middleware('admin.auth:products.update');
        Route::livewire('/products/{productId}', Business\ProductView::class)->middleware('admin.auth:products.read');
        Route::livewire('/products/{productId}/view', Business\ProductView::class)->middleware('admin.auth:products.read');
    });
});
