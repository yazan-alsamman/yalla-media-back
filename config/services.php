<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'api_version' => env('META_API_VERSION', 'v21.0'),
        'redirect_uri' => env('META_REDIRECT_URI'),
        'frontend_redirect' => env('META_FRONTEND_REDIRECT_URI', 'http://localhost:5173/integrations/meta-callback'),
        'scopes' => array_values(array_filter(array_map('trim', explode(',', (string) env('META_SCOPES', 'ads_management,ads_read,business_management'))))),
        'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),
        'insights_lookback_days' => (int) env('META_INSIGHTS_LOOKBACK', 7),
        'graph_max_retries' => max(1, min(8, (int) env('META_GRAPH_MAX_RETRIES', 3))),
    ],

    'firebase' => [
        'server_key' => env('FIREBASE_SERVER_KEY'),
    ],

];
