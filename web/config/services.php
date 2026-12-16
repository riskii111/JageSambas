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

    'gemini' => [
        'key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'fallback_model' => env('GEMINI_FALLBACK_MODEL', ''),
    ],

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY', ''),
        'model' => env('OPENROUTER_MODEL', 'openai/gpt-4o-mini'),
        'fallback_model' => env('OPENROUTER_FALLBACK_MODEL', ''),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
    ],

    'bmkg' => [
        'base_url' => env('BMKG_API_BASE_URL', 'https://api.bmkg.go.id/publik/prakiraan-cuaca'),
        'allow_live_nowcast_in_tests' => false,
    ],

    'jagesambas' => [
        'allow_simulated_climatology' => env('JAGESAMBAS_ALLOW_SIMULATED', env('APP_ENV', 'local') !== 'production'),
        'enable_bwsk_layer' => env('JAGESAMBAS_ENABLE_BWSK_LAYER', true),
        'big_wms_url' => env('BIG_PASUT_WMS_URL', 'https://srgi.big.go.id/spatial_service/pasut_raster/wms'),
        'big_station_url' => env('BIG_PASUT_STATION_URL', 'https://srgi.big.go.id/api/pasut/stations/single/PMKT'),
        'glofas_api_url' => env('GLOFAS_API_URL', 'https://flood-api.open-meteo.com/v1/flood'),
        'open_meteo_weather_url' => env('OPEN_METEO_WEATHER_URL', 'https://api.open-meteo.com/v1/forecast'),
    ],

    'webpush' => [
        'vapid_public_key' => env('VAPID_PUBLIC_KEY', ''),
        'vapid_private_key' => env('VAPID_PRIVATE_KEY', ''),
        'vapid_subject' => env('VAPID_SUBJECT', 'mailto:pusdalops@jagesambas.go.id'),
    ],

];
