<?php

use App\Modules\Automations\Http\Controllers\AutomationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', 'organization', 'workspace', 'permission:automations.manage'])->group(function () {
    Route::get('automations', [AutomationController::class, 'index']);
    Route::post('automations', [AutomationController::class, 'store']);
    Route::patch('automations/{automation}', [AutomationController::class, 'update']);
    Route::delete('automations/{automation}', [AutomationController::class, 'destroy']);
    Route::post('automations/{automation}/run', [AutomationController::class, 'run'])->middleware('throttle:ai');
    Route::get('automations/{automation}/runs', [AutomationController::class, 'runs']);
});
