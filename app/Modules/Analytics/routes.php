<?php

use App\Modules\Analytics\Http\Controllers\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api-or-session', 'organization', 'workspace', 'permission:analytics.view'])->group(function () {
    Route::get('analytics', [AnalyticsController::class, 'show']);
    Route::get('analytics/export', [AnalyticsController::class, 'export']);
});
