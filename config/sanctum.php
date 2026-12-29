<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;
use Laravel\Sanctum\Sanctum;

// O Sanctum é usado só para a sessão por cookie da SPA. As API keys públicas
// terão guard próprio, vinculado à organização.
return [
    'stateful' => array_filter(explode(',', (string) env(
        'SANCTUM_STATEFUL_DOMAINS',
        'localhost:5173,localhost:8000'.Sanctum::currentApplicationUrlWithPort(),
    ))),

    'guard' => ['web'],

    'expiration' => null,

    'token_prefix' => '',

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => PreventRequestForgery::class,
    ],
];
