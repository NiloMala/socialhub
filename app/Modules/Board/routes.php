<?php

use App\Modules\Board\Http\Controllers\AgentTaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('agent-tasks')->middleware(['api-or-session', 'organization', 'workspace'])->group(function () {
    Route::middleware('permission:posts.view')->group(function () {
        Route::get('/', [AgentTaskController::class, 'index']);
        Route::get('agents', [AgentTaskController::class, 'agents']);
        Route::get('{task}', [AgentTaskController::class, 'show']);
    });

    Route::middleware('permission:posts.create')->group(function () {
        Route::post('/', [AgentTaskController::class, 'store']);
        Route::post('{task}/messages', [AgentTaskController::class, 'reply']);
        Route::post('{task}/complete', [AgentTaskController::class, 'complete']);
        Route::post('{task}/cancel', [AgentTaskController::class, 'cancel']);
    });
});
