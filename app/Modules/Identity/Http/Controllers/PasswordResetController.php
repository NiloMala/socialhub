<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Models\User;
use App\Modules\Identity\Actions\EndSessions;
use App\Support\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordResetController
{
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:190']]);

        // O resultado é ignorado para não revelar se a conta existe.
        Password::sendResetLink(['email' => Str::lower($data['email'])]);

        return response()->json(['data' => [
            'message' => 'Se existir uma conta com esse e-mail, enviaremos um link para redefinir a senha.',
        ]], 202);
    }

    public function reset(Request $request, EndSessions $endSessions): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', 'max:72', 'confirmed', PasswordRule::defaults()],
        ]);
        $data['email'] = Str::lower($data['email']);

        $status = Password::reset($data, function (User $user, string $password) use ($endSessions) {
            $user->forceFill(['password' => $password])->save();
            $endSessions->handle($user);
            Audit::record('user.password_reset', $user->id, subject: $user);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => [__('passwords.token')]]);
        }

        return response()->json(['data' => ['message' => 'Senha redefinida. Faça login com a nova senha.']]);
    }
}
