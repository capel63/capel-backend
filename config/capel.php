<?php

return [

    'play_store_url' => 'https://play.google.com/store/apps/details?id=com.capel.jeshmarket',

    'default_logo' => '/assets/img/logo.png',

    'uploads_path' => public_path('uploads'),

    'drive_cache_path' => storage_path('app/drive-cache'),

    'website_url' => rtrim(env('CAPEL_WEBSITE_URL', 'https://capelinfosys.com'), '/'),

    'campaign_delay_ms' => (int) env('MAIL_CAMPAIGN_DELAY_MS', 200),

    'api_url' => rtrim((string) env('CAPEL_API_URL', ''), '/'),

    'allowed_origins' => env('CAPEL_ALLOWED_ORIGINS', ''),

    'contact' => [
        'email' => 'info@capelinfosys.com',
        'phone' => '+91 90676 78300',
    ],

    'jwt_secret' => env('JWT_SECRET', ''),

    'gupshup' => [
        'api_key' => env('GUPSHUP_API_KEY'),
        'source' => env('GUPSHUP_SOURCE', '919664778542'),
        'src_name' => env('GUPSHUP_SRC_NAME', 'CapelMarket'),
        'otp_template' => env('GUPSHUP_TEMPLATE_ID', 'f4e728bc-ba8d-46c8-864c-e4d7ec6d4d98'),
        'registration_template' => env('GUPSHUP_BUSINESS_REGISTRATION_SUCCESS_TEMPLATE_ID', 'f8349630-c3e3-4631-9e50-4ef78dc69d71'),
        'block_template' => env('GUPSHUP_BUSINESS_BLOCK_TEMPLATE_ID', 'e5f8b22d-5eb7-4b88-8b5f-fec42f48cc7e'),
        'unblock_template' => env('GUPSHUP_BUSINESS_UNBLOCK_TEMPLATE_ID', 'f3c733e5-b1dd-482f-abcf-3440768c8e42'),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    'google_drive' => [
        'token_key' => env('GOOGLE_TOKEN_ENCRYPTION_KEY'),
    ],

];
