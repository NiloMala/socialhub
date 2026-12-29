<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\EmailVerificationController;
use App\Modules\Identity\Http\Controllers\GoogleController;
use App\Modules\Identity\Http\Controllers\MeController;
use App\Modules\Identity\Http\Controllers\PasswordResetController;
use App\Modules\Identity\Http\Controllers\SessionController;
use App\Modules\Identity\Http\Middleware\RequireStatefulOrigin;
use Illuminate\Support\Facades\Route;

// Aberta a partir do e-mail, sem exigir login.
Route::get('auth/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->name('auth.email.verify');

// Diz ao front quais formas de entrada estão configuradas.
Route::get('auth/providers', fn () => ['data' => ['google' => GoogleController::enabled()]]);

Route::middleware(RequireStatefulOrigin::class)->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:password');
    Route::post('auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password');

    Route::middleware('auth:web')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/email/resend', [EmailVerificationController::class, 'resend'])->middleware('throttle:verification');
        Route::get('me/sessions', [SessionController::class, 'index']);
        Route::delete('me/sessions', [SessionController::class, 'destroyOthers']);
        Route::delete('me/sessions/{session}', [SessionController::class, 'destroy']);
        Route::put('me/password', [MeController::class, 'password'])->middleware('throttle:password');
    });
});

Route::middleware('auth:web')->group(function () {
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me', [MeController::class, 'update']);
});
