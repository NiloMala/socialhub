<?php

use App\Modules\Campaigns\Http\Controllers\RedirectController;
use App\Support\Http\SpaController;
use Illuminate\Support\Facades\Route;

// Rotas do navegador são do React Router; as demais seguem para o Laravel.
// Antes da rota da SPA, que captura todo o resto.
Route::get('r/{code}', RedirectController::class)->withoutMiddleware('web')->middleware('throttle:120,1')->whereAlphaNumeric('code');

Route::get('/{path?}', SpaController::class)
    ->where('path', '^(?!(?:api|sanctum|storage|spa|up)(?:/|$)).*$')
    ->withoutMiddleware('web');
