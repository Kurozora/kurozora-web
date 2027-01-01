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

    'ses' => [
        'key' => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => env('SES_REGION', 'us-east-1'),
    ],

    'stripe' => [
        'model' => App\Models\User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'amazon' => [
        'music' => [
            'base' => 'https://amazon.com/music/player/',
            'albums' => 'https://amazon.com/music/player/albums/',
        ]
    ],

    'apple' => [
        'team_id' => env('APPLE_TEAM_ID'),
        'key_id' => env('APPLE_KEY_ID'),
        'private_key' => str_replace('#', "\n", env('APPLE_PRIVATE_KEY') ?? ''), // with double quote; otherwise \n isn't parsed.
        'client_id' => env('APPLE_CLIENT_ID', 'app.kurozora.web.tracker'),
        'client_secret' => null, // required by Socialite; minted per request from the private key.
        'redirect' => env('APPLE_REDIRECT_URI', '/siwa/callback'),
        'store_kit' => [
            'password' => env('SK_APP_PASSWORD'),
            'issuer_id' => env('SK_ISSUER_ID'),
            'key_id' => env('SK_KEY_ID'),
            'bundle_id' => env('SK_BUNDLE_ID'),
            'private_key' => str_replace('#', "\n", env('SK_PRIVATE_KEY') ?? ''), // with double quote; otherwise \n isn't parsed.
        ],
        'connect' => [
            'issuer_id' => env('ASC_ISSUER_ID'),
            'key_id' => env('ASC_KEY_ID'),
            'private_key' => str_replace('#', "\n", env('ASC_PRIVATE_KEY') ?? ''), // with double quote; otherwise \n isn't parsed.
            'app_id' => env('ASC_APP_ID', '1476153872'),
        ],
        'music' => [
            'token_ttl' => (int) env('APPLE_MUSIC_TOKEN_TTL', 43200),
        ],
        'maps' => [
            'token_ttl' => (int) env('APPLE_MAPS_TOKEN_TTL', 1800),
        ],
    ],

    'deezer' => [
        'url' => 'https://deezer.com/',
        'track' => 'https://deezer.com/track/',
    ],

    'discord' => [
        'client_id' => env('DISCORD_CLIENT_ID', '954674154924294184'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),
        'redirect' => env('DISCORD_REDIRECT_URI', '/discord/callback'),
    ],

    'klipy' => [
        'key' => env('KLIPY_API_KEY'),
    ],

    'ko-fi' => [
        'url' => 'https://ko-fi.com/' . env('KOFI_HANDLE', 'kurozora'),
        'username' => env('KOFI_HANDLE', 'kurozora'),
    ],

    'nekos_best' => [
        'user_agent' => env('NEKOS_BEST_USER_AGENT', 'Kurozora (https://kurozora.app)'),
    ],

    'open_collective' => [
        'url' => 'https://opencollective.com/' . env('OPEN_COLLECTIVE_HANDLE', 'kurozora'),
        'username' => env('OPEN_COLLECTIVE_HANDLE', 'kurozora'),
    ],

    'patreon' => [
        'url' => 'https://patreon.com/' . env('PATREON_HANDLE', 'kurozora'),
        'username' => env('PATREON_HANDLE', 'kurozora'),
        'client_id' => env('PATREON_CLIENT_ID'),
        'client_secret' => env('PATREON_CLIENT_SECRET'),
        'redirect' => env('PATREON_REDIRECT_URI', '/patreon/callback'),
        'campaign_id' => env('PATREON_CAMPAIGN_ID'),
    ],

    'paypal' => [
        'url' => 'https://paypal.com/paypalme/' . env('PAYPAL_HANDLE', 'Kiritokatklian'),
        'username' => env('PAYPAL_HANDLE', 'Kiritokatklian'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'spotify' => [
        'url' => 'https://spotify.com/',
        'track' => 'https://open.spotify.com/track/',
    ],

    'youtube' => [
        'url' => 'https://youtube.com/',
        'music' => [
            'base' => 'https://music.youtube.com/',
            'watch' => 'https://music.youtube.com/watch?v='
        ],
        'api_key' => env('YOUTUBE_API_KEY'),
    ],

];
