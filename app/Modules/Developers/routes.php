<?php

use App\Modules\Developers\Http\Controllers\ApiKeyController;
use App\Modules\Developers\Http\Controllers\OpenApiController;
use App\Modules\Developers\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('openapi.json', OpenApiController::class);

// Gestão de chaves e webhooks: só pelo painel, nunca por chave de API.
Route::middleware(['auth:web', 'organization', 'permission:developers.manage'])->group(function () {
    Route::get('api-keys', [ApiKeyController::class, 'index']);
    Route::post('api-keys', [ApiKeyController::class, 'store']);
    Route::patch('api-keys/{key}', [ApiKeyController::class, 'update']);
    Route::delete('api-keys/{key}', [ApiKeyController::class, 'destroy']);

    Route::get('webhooks', [WebhookController::class, 'index']);
    Route::post('webhooks', [WebhookController::class, 'store']);
    Route::patch('webhooks/{webhook}', [WebhookController::class, 'update']);
    Route::delete('webhooks/{webhook}', [WebhookController::class, 'destroy']);
    Route::post('webhooks/{webhook}/test', [WebhookController::class, 'test'])->middleware('throttle:social-connect');
    Route::get('webhooks/{webhook}/deliveries', [WebhookController::class, 'deliveries']);
    Route::post('webhook-deliveries/{delivery}/resend', [WebhookController::class, 'resend'])->middleware('throttle:social-connect');
});
