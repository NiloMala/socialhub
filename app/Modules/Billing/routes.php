<?php

use App\Modules\Billing\Http\Controllers\AdminController;
use App\Modules\Billing\Http\Controllers\BillingController;
use App\Modules\Billing\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Público: usado pela página de preços.
Route::get('plans', [BillingController::class, 'plans']);

Route::get('billing', [BillingController::class, 'show'])
    ->middleware(['auth:web', 'organization', 'permission:organization.view']);

Route::middleware(['auth:web', 'organization', 'permission:billing.manage'])->prefix('billing')->group(function () {
    Route::get('quote', [BillingController::class, 'quote']);
    Route::post('checkout', [BillingController::class, 'checkout'])->middleware('throttle:social-connect');
    Route::post('sync', [BillingController::class, 'sync'])->middleware('throttle:social-connect');
    Route::post('cancel', [BillingController::class, 'cancel']);
});

// Chamado pelo Mercado Pago: sem sessão, autenticado pela assinatura do aviso.
Route::post('webhooks/mercadopago', [WebhookController::class, 'mercadopago'])->middleware('throttle:120,1');

Route::prefix('admin')->middleware(['auth:web', 'platform-admin'])->group(function () {
    Route::get('overview', [AdminController::class, 'overview']);
    Route::get('organizations', [AdminController::class, 'organizations']);
    Route::put('organizations/{organization}/subscription', [AdminController::class, 'subscribe']);
    Route::get('plans', [AdminController::class, 'plans']);
    Route::patch('plans/{plan}', [AdminController::class, 'updatePlan']);
    Route::get('audit-logs', [AdminController::class, 'audit']);
});
