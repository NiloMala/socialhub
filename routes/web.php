<?php

use App\Modules\Campaigns\Http\Controllers\RedirectController;
use App\Modules\Developers\Http\Controllers\OAuthConsentController;
use App\Modules\Identity\Http\Controllers\GoogleController;
use App\Modules\Posts\Http\Controllers\PublicApprovalController;
use App\Modules\Social\Http\Controllers\MetaAuthController;
use App\Modules\Social\Http\Controllers\OAuthController;
use App\Modules\Social\Http\Controllers\PublicConnectionController;
use App\Modules\Social\Services\TemporaryMedia;
use App\Support\Http\SpaController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Rotas do navegador são do React Router; as demais seguem para o Laravel.
// Antes da rota da SPA, que captura todo o resto.
Route::get('r/{code}', RedirectController::class)->withoutMiddleware('web')->middleware('throttle:120,1')->whereAlphaNumeric('code');

Route::middleware('throttle:20,1')->group(function () {
    Route::get('auth/google/redirect', [GoogleController::class, 'redirect']);
    Route::get('auth/google/callback', [GoogleController::class, 'callback']);
    Route::get('auth/meta/callback', [MetaAuthController::class, 'callback']);
    Route::get('auth/{network}/callback', [OAuthController::class, 'callback'])->where('network', OAuthController::NETWORKS);
});

// Autorização de agentes (OAuth): login próprio e escolha do que o agente pode fazer.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('oauth/entrar', [OAuthConsentController::class, 'loginForm']);
    Route::post('oauth/entrar', [OAuthConsentController::class, 'login']);
    Route::post('oauth/consentir', [OAuthConsentController::class, 'approve'])->middleware('auth:web');
});

// Imagens temporárias que a Meta busca ao publicar; só com link assinado.
Route::get('meta-media/{file}', function (string $file) {
    $path = TemporaryMedia::DIRECTORY.'/'.$file;
    abort_unless(Storage::disk(TemporaryMedia::DISK)->exists($path), 404);

    return Storage::disk(TemporaryMedia::DISK)->response($path, headers: [
        'Content-Type' => TemporaryMedia::TYPES[pathinfo($file, PATHINFO_EXTENSION)],
    ]);
})->where('file', '[A-Za-z0-9]{40}\.(jpg|mp4|mov)')->middleware('signed')->withoutMiddleware('web')->name('meta.media');

// Servida pelo Laravel para ser lida sem JavaScript (análise das plataformas).
Route::get('privacidade', fn () => view('legal.privacy', [
    ...config('socialhub.legal'),
    'auditMonths' => config('socialhub.retention.audit_months'),
    'notificationDays' => config('socialhub.retention.notification_days'),
]))->withoutMiddleware('web');

// Aprovação pelo cliente final, sem conta: o token do endereço é a credencial.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('aprovar/{token}', [PublicApprovalController::class, 'show'])->where('token', '[A-Za-z0-9]{48}');
    Route::post('aprovar/{token}', [PublicApprovalController::class, 'decide'])->where('token', '[A-Za-z0-9]{48}');
});

// Link de conexão do cliente: sem login, só conecta contas.
Route::prefix('conectar/{token}')->where(['token' => '[A-Za-z0-9]{48}', 'network' => '[a-z]+'])->group(function () {
    Route::get('/', [PublicConnectionController::class, 'show'])->middleware('throttle:30,1');
    Route::middleware('throttle:social-connect')->group(function () {
        Route::post('{network}', [PublicConnectionController::class, 'start']);
        Route::post('{network}/dados', [PublicConnectionController::class, 'secret']);
    });
});

Route::view('ajuda', 'help.index', ['email' => config('socialhub.legal.email')])->withoutMiddleware('web');

Route::get('termos', fn () => view('legal.terms', config('socialhub.legal')))->withoutMiddleware('web');

Route::get('/{path?}', SpaController::class)
    ->where('path', '^(?!(?:api|sanctum|storage|spa|up|oauth|aprovar|conectar|\.well-known)(?:/|$)).*$')
    ->withoutMiddleware('web');
