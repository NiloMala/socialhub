<?php

use App\Modules\Identity\Http\Middleware\RequireStatefulOrigin;
use App\Modules\Privacy\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

// Só pela sessão, sempre com a senha.
Route::middleware([RequireStatefulOrigin::class, 'auth:web', 'throttle:password'])->group(function () {
    Route::post('me/export', [PrivacyController::class, 'export']);
    Route::delete('me', [PrivacyController::class, 'destroyAccount']);
    Route::delete('organization', [PrivacyController::class, 'destroyOrganization'])->middleware('organization');
});
