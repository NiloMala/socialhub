<?php

use App\Modules\Posts\Http\Controllers\AgentReportController;
use App\Modules\Posts\Http\Controllers\ApprovalLinkController;
use App\Modules\Posts\Http\Controllers\PostController;
use App\Modules\Posts\Http\Controllers\PublishingController;
use App\Modules\Posts\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api-or-session', 'organization', 'workspace'])->group(function () {
    Route::middleware('permission:posts.view')->group(function () {
        Route::get('posts', [PostController::class, 'index']);
        Route::get('posts/{post}', [PostController::class, 'show']);
        Route::get('posts/{post}/events', [PostController::class, 'events']);
        Route::get('posts/{post}/validation', [PostController::class, 'validation']);
        Route::get('calendar', [PublishingController::class, 'calendar']);
        Route::get('content-templates', [TemplateController::class, 'index']);
    });

    Route::middleware('permission:posts.create')->group(function () {
        Route::post('posts', [PostController::class, 'store']);
        Route::patch('posts/{post}', [PostController::class, 'update']);
        Route::delete('posts/{post}', [PostController::class, 'destroy']);
        Route::post('posts/{post}/duplicate', [PostController::class, 'duplicate']);
        Route::post('posts/{post}/submit', [PostController::class, 'submit']);
        Route::post('content-templates', [TemplateController::class, 'store']);
        Route::patch('content-templates/{template}', [TemplateController::class, 'update']);
        Route::delete('content-templates/{template}', [TemplateController::class, 'destroy']);
    });

    Route::middleware('permission:posts.approve')->group(function () {
        Route::post('posts/{post}/approve', [PostController::class, 'approve']);
        Route::post('posts/{post}/reject', [PostController::class, 'reject']);
        Route::post('posts/{post}/approval-link', [ApprovalLinkController::class, 'store']);
        Route::delete('posts/{post}/approval-link', [ApprovalLinkController::class, 'destroy']);
    });

    Route::middleware('permission:posts.publish')->group(function () {
        Route::post('posts/import', [PublishingController::class, 'import']);
        Route::post('posts/{post}/publish', [PublishingController::class, 'publish']);
        Route::post('posts/{post}/retry', [PublishingController::class, 'retry']);
    });

    Route::middleware('permission:posts.schedule')->group(function () {
        Route::post('posts/{post}/schedule', [PublishingController::class, 'schedule']);
        Route::post('posts/{post}/cancel', [PublishingController::class, 'cancel']);
    });

    Route::get('reports/agents', [AgentReportController::class, 'show'])->middleware('permission:analytics.view');
});
