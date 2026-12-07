<?php

return [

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

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
    ],

    'openstreetmap' => [
        'enabled' => filter_var(env('OSM_PLACES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'nominatim_url' => rtrim((string) env('OSM_NOMINATIM_URL', 'https://nominatim.openstreetmap.org'), '/'),
        'overpass_url' => (string) env('OSM_OVERPASS_URL', 'https://overpass-api.de/api/interpreter'),
        'web_url' => rtrim((string) env('OSM_WEB_URL', 'https://www.openstreetmap.org'), '/'),
        'user_agent' => (string) env('OSM_USER_AGENT', 'GALA.ai/1.0 (https://gala.ai)'),
    ],

    'google_auth' => [
        'client_ids' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('GOOGLE_OAUTH_CLIENT_IDS', ''))
        ))),
    ],

];
