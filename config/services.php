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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/google/callback',
    ],

    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'config_id' => env('META_LOGIN_CONFIG_ID'),
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/meta/callback',
    ],

    'linkedin' => [
        'client_id' => env('LINKEDIN_CLIENT_ID'),
        'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/linkedin/callback',
        // Versão da API no formato AAAAMM; o LinkedIn desativa as antigas depois de um ano.
        'version' => env('LINKEDIN_VERSION', '202611'),
    ],

    // api_url: no acesso de teste, https://api-sandbox.pinterest.com/v5.
    'pinterest' => [
        'app_id' => env('PINTEREST_APP_ID'),
        'app_secret' => env('PINTEREST_APP_SECRET'),
        'api_url' => env('PINTEREST_API_URL', 'https://api.pinterest.com/v5'),
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/pinterest/callback',
    ],

    'threads' => [
        'app_id' => env('THREADS_APP_ID'),
        'app_secret' => env('THREADS_APP_SECRET'),
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/threads/callback',
    ],

    // Usa o ID e a chave de 'google' (mesmo cliente OAuth).
    'tiktok' => [
        'client_key' => env('TIKTOK_CLIENT_KEY'),
        'client_secret' => env('TIKTOK_CLIENT_SECRET'),
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/tiktok/callback',
    ],

    'youtube' => [
        'redirect' => rtrim((string) env('APP_URL'), '/').'/auth/youtube/callback',
    ],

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

];
