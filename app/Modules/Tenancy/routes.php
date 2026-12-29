<?php

use App\Modules\Identity\Http\Middleware\RequireStatefulOrigin;
use App\Modules\Tenancy\Http\Controllers\InvitationController;
use App\Modules\Tenancy\Http\Controllers\MemberController;
use App\Modules\Tenancy\Http\Controllers\OrganizationController;
use App\Modules\Tenancy\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:web')->group(function () {
    Route::post('organizations', [OrganizationController::class, 'store'])->middleware('throttle:organizations');

    Route::middleware('organization')->group(function () {
        Route::post('organization/leave', [MemberController::class, 'leave']);
        Route::get('roles', [MemberController::class, 'roles'])->middleware('permission:members.view');
        Route::get('members', [MemberController::class, 'index'])->middleware('permission:members.view');

        Route::middleware('permission:members.manage')->group(function () {
            Route::patch('members/{member}', [MemberController::class, 'update']);
            Route::delete('members/{member}', [MemberController::class, 'destroy']);
            Route::get('invitations', [InvitationController::class, 'index']);
            Route::post('invitations', [InvitationController::class, 'store'])->middleware('throttle:invitations');
            Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])->middleware('throttle:invitations');
            Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy']);
        });

        Route::get('organization', [OrganizationController::class, 'show'])->middleware('permission:organization.view');
        Route::patch('organization', [OrganizationController::class, 'update'])->middleware('permission:organization.update');

        Route::middleware('permission:workspaces.manage')->group(function () {
            Route::post('workspaces', [WorkspaceController::class, 'store']);
            Route::patch('workspaces/{workspace}', [WorkspaceController::class, 'update']);
            Route::delete('workspaces/{workspace}', [WorkspaceController::class, 'destroy']);
        });
    });
});

Route::middleware(['api-or-session', 'organization', 'permission:workspaces.view'])->group(function () {
    Route::get('workspaces', [WorkspaceController::class, 'index']);
    Route::get('workspaces/{workspace}', [WorkspaceController::class, 'show']);
});

// Fora do grupo autenticado: o convidado pode ainda não ter conta.
Route::middleware([RequireStatefulOrigin::class, 'throttle:invitation-token'])->group(function () {
    Route::post('invitations/lookup', [InvitationController::class, 'lookup']);
    Route::post('invitations/accept', [InvitationController::class, 'accept']);
});
