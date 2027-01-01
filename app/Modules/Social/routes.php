<?php

use App\Modules\Social\Http\Controllers\ConnectionLinkController;
use App\Modules\Social\Http\Controllers\MetaAuthController;
use App\Modules\Social\Http\Controllers\OAuthController;
use App\Modules\Social\Http\Controllers\SocialAccountController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api-or-session', 'organization'])->group(function () {
    Route::get('social-providers', [SocialAccountController::class, 'providers'])->middleware('permission:accounts.view');

    Route::middleware('workspace')->group(function () {
        Route::middleware('permission:accounts.view')->group(function () {
            Route::get('social-accounts', [SocialAccountController::class, 'index']);
            Route::get('social-accounts/{account}', [SocialAccountController::class, 'show']);
        });

        // Só o vínculo com a marca: serve também à chave de API, que nunca gerencia contas.
        Route::put('social-accounts/{account}/brand', [SocialAccountController::class, 'assignBrand'])->middleware('permission:brands.manage');

        Route::middleware('permission:accounts.manage')->group(function () {
            Route::get('connection-links', [ConnectionLinkController::class, 'index']);
            Route::post('connection-links', [ConnectionLinkController::class, 'store'])->middleware('throttle:social-connect');
            Route::delete('connection-links/{link}', [ConnectionLinkController::class, 'destroy']);
            Route::post('social-accounts', [SocialAccountController::class, 'store'])->middleware('throttle:social-connect');
            Route::post('social-accounts/{network}/start', [OAuthController::class, 'start'])->where('network', OAuthController::NETWORKS)->middleware('throttle:social-connect');
            Route::post('social-accounts/meta/start', [MetaAuthController::class, 'start'])->middleware('throttle:social-connect');
            Route::post('social-accounts/{account}/reconnect', [SocialAccountController::class, 'reconnect'])->middleware('throttle:social-connect');
            Route::post('social-accounts/{account}/verify', [SocialAccountController::class, 'verify'])->middleware('throttle:social-connect');
            Route::get('social-accounts/{account}/boards', [SocialAccountController::class, 'boards'])->middleware('throttle:social-connect');
            Route::put('social-accounts/{account}/board', [SocialAccountController::class, 'assignBoard'])->middleware('throttle:social-connect');
            Route::patch('social-accounts/{account}', [SocialAccountController::class, 'update']);
            Route::delete('social-accounts/{account}', [SocialAccountController::class, 'destroy']);
        });
    });
});
