<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'publishable' => env('STRIPE_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'razorpay' => [
        'key' => env('RAZORPAY_KEY_ID', env('RAZORPAY_KEY')),
        'secret' => env('RAZORPAY_KEY_SECRET', env('RAZORPAY_SECRET')),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => env('RAZORPAY_API_URL', 'https://api.razorpay.com/v1'),
    ],

    'seo' => [
        'timeout' => env('SEO_PROVIDER_TIMEOUT', 12),
        'cache_minutes' => env('SEO_METRICS_CACHE_MINUTES', 1440),
        'semrush' => [
            'api_key' => env('SEMRUSH_API_KEY'),
            'base_url' => env('SEMRUSH_API_URL', 'https://api.semrush.com/'),
            'database' => env('SEMRUSH_DATABASE', 'us'),
        ],
        'ahrefs' => [
            'api_key' => env('AHREFS_API_KEY'),
            'base_url' => env('AHREFS_API_URL', 'https://api.ahrefs.com/v3'),
        ],
        'similarweb' => [
            'api_key' => env('SIMILARWEB_API_KEY'),
            'base_url' => env('SIMILARWEB_API_URL', 'https://api.similarweb.com/v1'),
        ],
        'moz' => [
            'api_token' => env('MOZ_API_TOKEN'),
            'access_id' => env('MOZ_ACCESS_ID'),
            'secret_key' => env('MOZ_SECRET_KEY'),
            'base_url' => env('MOZ_API_URL', 'https://lsapi.seomoz.com/v2/url_metrics'),
        ],
        'majestic' => [
            'api_key' => env('MAJESTIC_API_KEY'),
            'base_url' => env('MAJESTIC_API_URL', 'https://api.majestic.com/api/json'),
        ],
    ],

];
