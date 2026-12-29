<?php

use App\Modules\Campaigns\Http\Controllers\CampaignController;
use App\Modules\Campaigns\Http\Controllers\ConversionController;
use App\Modules\Campaigns\Http\Controllers\CreatorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api-or-session', 'organization', 'workspace'])->group(function () {
    Route::middleware('permission:campaigns.view')->group(function () {
        Route::get('campaigns', [CampaignController::class, 'index']);
        Route::get('campaigns/{campaign}', [CampaignController::class, 'show']);
        Route::get('creators', [CreatorController::class, 'index']);
        Route::get('creators/{creator}', [CreatorController::class, 'show']);
    });

    Route::middleware('permission:campaigns.manage')->group(function () {
        Route::post('campaigns', [CampaignController::class, 'store']);
        Route::patch('campaigns/{campaign}', [CampaignController::class, 'update']);
        Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy']);
        Route::put('campaigns/{campaign}/creators/{creator}', [CampaignController::class, 'assign']);
        Route::delete('campaigns/{campaign}/creators/{creator}', [CampaignController::class, 'unassign']);
        Route::put('campaigns/{campaign}/posts/{post}', [CampaignController::class, 'attachPost']);
        Route::delete('campaigns/{campaign}/posts/{post}', [CampaignController::class, 'detachPost']);
        Route::post('campaigns/{campaign}/deliverables', [CampaignController::class, 'storeDeliverable']);
        Route::patch('deliverables/{deliverable}', [CampaignController::class, 'updateDeliverable']);
        Route::post('campaigns/{campaign}/links', [CampaignController::class, 'storeLink']);
        Route::post('conversions', [ConversionController::class, 'store']);
        Route::post('creators', [CreatorController::class, 'store']);
        Route::patch('creators/{creator}', [CreatorController::class, 'update']);
        Route::delete('creators/{creator}', [CreatorController::class, 'destroy']);
    });
});
