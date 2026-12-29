<?php

use App\Modules\Billing\Http\Controllers\AdminController;
use App\Modules\Billing\Http\Controllers\BillingController;
use Illuminate\Support\Facades\Route;

// Público: usado pela página de preços.
Route::get('plans', [BillingController::class, 'plans']);

Route::get('billing', [BillingController::class, 'show'])
    ->middleware(['auth:web', 'organization', 'permission:organization.view']);

Route::prefix('admin')->middleware(['auth:web', 'platform-admin'])->group(function () {
    Route::get('overview', [AdminController::class, 'overview']);
    Route::get('organizations', [AdminController::class, 'organizations']);
    Route::put('organizations/{organization}/subscription', [AdminController::class, 'subscribe']);
    Route::get('plans', [AdminController::class, 'plans']);
    Route::patch('plans/{plan}', [AdminController::class, 'updatePlan']);
    Route::get('audit-logs', [AdminController::class, 'audit']);
});
