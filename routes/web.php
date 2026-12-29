<?php

use App\Modules\Campaigns\Http\Controllers\RedirectController;
use App\Modules\Identity\Http\Controllers\GoogleController;
use App\Support\Http\SpaController;
use Illuminate\Support\Facades\Route;

// Rotas do navegador são do React Router; as demais seguem para o Laravel.
// Antes da rota da SPA, que captura todo o resto.
Route::get('r/{code}', RedirectController::class)->withoutMiddleware('web')->middleware('throttle:120,1')->whereAlphaNumeric('code');

Route::middleware('throttle:20,1')->group(function () {
    Route::get('auth/google/redirect', [GoogleController::class, 'redirect']);
    Route::get('auth/google/callback', [GoogleController::class, 'callback']);
});

// Servida pelo Laravel para ser lida sem JavaScript (análise das plataformas).
Route::get('privacidade', fn () => view('legal.privacy', [
    ...config('socialhub.legal'),
    'auditMonths' => config('socialhub.retention.audit_months'),
    'notificationDays' => config('socialhub.retention.notification_days'),
]))->withoutMiddleware('web');

Route::get('termos', fn () => view('legal.terms', config('socialhub.legal')))->withoutMiddleware('web');

Route::get('/{path?}', SpaController::class)
    ->where('path', '^(?!(?:api|sanctum|storage|spa|up)(?:/|$)).*$')
    ->withoutMiddleware('web');
