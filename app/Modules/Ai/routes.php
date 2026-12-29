<?php

use App\Modules\Ai\Http\Controllers\AiController;
use Illuminate\Support\Facades\Route;

Route::prefix('ai')->middleware(['api-or-session', 'organization'])->group(function () {
    Route::get('status', [AiController::class, 'status'])->middleware('permission:posts.view');

    Route::middleware('workspace')->group(function () {
        Route::get('generations', [AiController::class, 'index'])->middleware('permission:posts.view');
        Route::post('generations', [AiController::class, 'store'])
            ->middleware(['permission:posts.create', 'throttle:ai']);
        Route::post('images', [AiController::class, 'image'])
            ->middleware(['permission:posts.create', 'permission:media.manage', 'throttle:ai']);
    });
});
