<?php

declare(strict_types=1);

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

    // Every outbound call to Open-Meteo, GDACS and Unsplash.
    'outbound' => [
        'user_agent' => 'Tabijalan/1.0 (B2B travel planner demo API)',
        // Optional CA bundle path for TLS verification, for PHP builds without one (cURL error 60).
        // GDACS sends no intermediate certificate, so the bundle must also hold
        // "GlobalSign GCC R46 OV TLS CA 2025". Empty = PHP's default.
        'ca_bundle' => env('HTTP_CA_BUNDLE'),
    ],

    // Daily forecasts (free tier: non-commercial use only, CC BY 4.0 attribution).
    // Destination cover photos. Optional: without an access key photo is null everywhere and nothing is called.
    'unsplash' => [
        'access_key' => env('UNSPLASH_ACCESS_KEY'),
        'base_url' => env('UNSPLASH_BASE_URL', 'https://api.unsplash.com'),
        // utm_source on attribution links, as the Unsplash guidelines require.
        'app_name' => env('UNSPLASH_APP_NAME', 'tabijalan'),
    ],

    'open_meteo' => [
        'base_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1'),
    ],

    // Global Disaster Alert and Coordination System event list (no key).
    'gdacs' => [
        'base_url' => env('GDACS_BASE_URL', 'https://www.gdacs.org/gdacsapi/api'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
