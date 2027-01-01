<?php

use App\Modules\Ai\Http\Controllers\AiController;
use App\Modules\Ai\Http\Controllers\AiKeyController;
use App\Modules\Ai\Services\AiKeys;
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

Route::prefix('ai/keys')->middleware(['auth:web', 'organization', 'permission:developers.manage'])->group(function () {
    Route::get('/', [AiKeyController::class, 'index']);
    Route::put('{provider}', [AiKeyController::class, 'update'])->whereIn('provider', AiKeys::PROVIDERS)->middleware('throttle:10,1');
    Route::delete('{provider}', [AiKeyController::class, 'destroy'])->whereIn('provider', AiKeys::PROVIDERS);
});
