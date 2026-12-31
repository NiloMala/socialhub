<?php

use App\Modules\Insights\Http\Controllers\AttentionController;
use App\Modules\Insights\Http\Controllers\DashboardController;
use App\Modules\Insights\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Leitura também por chave de API; as notificações são só do usuário.
Route::get('dashboard', DashboardController::class)
    ->middleware(['api-or-session', 'organization', 'workspace', 'permission:posts.view']);

Route::get('attention', AttentionController::class)
    ->middleware(['api-or-session', 'organization', 'workspace', 'permission:posts.view']);

Route::middleware(['auth:web', 'organization'])->group(function () {
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/count', [NotificationController::class, 'count']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
});
