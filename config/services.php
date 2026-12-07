<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'browsershot' => [
        'chrome' => env('BROWSERSHOT_CHROME_PATH'),
        'node' => env('BROWSERSHOT_NODE_BINARY'),
        'npm' => env('BROWSERSHOT_NPM_BINARY'),
        'timeout' => (int) env('BROWSERSHOT_TIMEOUT', 60),
        'temp_dir' => env('BROWSERSHOT_TEMP_DIR', storage_path('app/browsershot-tmp')),
        'no_sandbox' => filter_var(env('BROWSERSHOT_NO_SANDBOX', true), FILTER_VALIDATE_BOOLEAN),
        'auto_detect' => filter_var(env('BROWSERSHOT_AUTO_DETECT', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | PDF Remote Renderer (Chrome remote, mis. Browserless)
    |--------------------------------------------------------------------------
    | Dipakai oleh App\Services\PdfRenderer buat generate PDF di hosting
    | cPanel yang nggak bisa jalanin Node/Chrome sendiri.
    */
    'pdf' => [
        'url' => env('PDF_API_URL', 'https://production-sfo.browserless.io'),
        'token' => env('PDF_API_TOKEN'),
    ],

];
