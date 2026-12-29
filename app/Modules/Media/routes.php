<?php

use App\Modules\Media\Http\Controllers\MediaController;
use App\Modules\Media\Http\Controllers\MediaFileController;
use App\Modules\Media\Http\Controllers\MediaFolderController;
use Illuminate\Support\Facades\Route;

// Sem o limite da API: uma grade de miniaturas faz dezenas de requisições.
Route::get('media/{id}/file/{variant}', MediaFileController::class)
    ->whereIn('variant', ['original', 'thumbnail'])
    ->withoutMiddleware('throttle:api')
    ->name('media.file');

Route::middleware(['api-or-session', 'organization', 'workspace'])->group(function () {
    Route::middleware('permission:media.view')->group(function () {
        Route::get('media', [MediaController::class, 'index']);
        Route::get('media/usage', [MediaController::class, 'usage']);
        Route::get('media/{media}', [MediaController::class, 'show']);
        Route::get('media-folders', [MediaFolderController::class, 'index']);
    });

    Route::middleware('permission:media.manage')->group(function () {
        Route::post('media', [MediaController::class, 'store'])->middleware('throttle:uploads');
        Route::patch('media/{media}', [MediaController::class, 'update']);
        Route::delete('media/{media}', [MediaController::class, 'destroy']);
        Route::post('media-folders', [MediaFolderController::class, 'store']);
        Route::patch('media-folders/{folder}', [MediaFolderController::class, 'update']);
        Route::delete('media-folders/{folder}', [MediaFolderController::class, 'destroy']);
    });
});
