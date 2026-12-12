<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third-party provider credentials (kept on the backend only)
    |--------------------------------------------------------------------------
    |
    | These values are read from the .env file and must never be shipped
    | inside the Android application.
    |
    */

    'sumsub' => [
        'app_token' => env('SUMSUB_APP_TOKEN'),
        'app_secret' => env('SUMSUB_APP_SECRET'),
        'base_url' => rtrim(env('SUMSUB_API_BASE_URL', 'https://api.sumsub.com'), '/'),
        'level_name' => env('SUMSUB_LEVEL_NAME', 'basic-kyc-level'),
        'webhook_secret' => env('SUMSUB_WEBHOOK_SECRET'),
        'webhook_url' => env('SUMSUB_WEBHOOK_URL'),
    ],

    'falai' => [
        'key' => env('FAL_AI_KEY'),
        'endpoint' => rtrim(env('FAL_AI_ENDPOINT', 'https://queue.fal.run/fal-ai/kling-video/v1.6/standard/image-to-video'), '/'),
    ],

];
