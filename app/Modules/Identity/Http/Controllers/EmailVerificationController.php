<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Models\User;
use App\Support\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController
{
    public function resend(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['data' => ['message' => 'E-mail de verificação enviado.']], 202);
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->hasValidSignature() ? User::find($id) : null;

        if (! $user || ! hash_equals(hash('sha256', $user->getEmailForVerification()), $hash)) {
            return $this->toFrontend('invalid');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            Audit::record('user.email_verified', $user->id, subject: $user);
        }

        return $this->toFrontend('success');
    }

    private function toFrontend(string $status): RedirectResponse
    {
        return redirect()->away(config('socialhub.frontend_url').'/email-verificado?status='.$status);
    }
}
