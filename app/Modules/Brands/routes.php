<?php

use App\Modules\Brands\Http\Controllers\BrandController;
use App\Modules\Brands\Http\Controllers\BrandKitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api-or-session', 'organization', 'workspace'])->group(function () {
    Route::middleware('permission:brands.view')->group(function () {
        Route::get('brands', [BrandController::class, 'index']);
        Route::get('brands/{brand}', [BrandController::class, 'show']);
        Route::get('brands/{brand}/kit', [BrandKitController::class, 'show']);
    });

    Route::middleware('permission:brands.manage')->group(function () {
        Route::post('brands', [BrandController::class, 'store']);
        Route::patch('brands/{brand}', [BrandController::class, 'update']);
        Route::delete('brands/{brand}', [BrandController::class, 'destroy']);
        Route::put('brands/{brand}/kit', [BrandKitController::class, 'update']);
    });
});
