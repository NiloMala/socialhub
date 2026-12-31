<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Models\User;
use App\Support\Audit\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/** Entrar com Google. Rotas de navegador: os erros voltam para a tela de login. */
class GoogleController
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect('/login?erro=google');
        }

        $email = Str::lower(trim((string) $google->getEmail()));
        $verified = filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || ! $verified) {
            return redirect('/login?erro=google');
        }

        $user = User::where('google_id', $google->getId())->first();

        if (! $user) {
            $user = User::where('email', $email)->first();

            // Conta sem e-mail confirmado pode ter sido criada por outra pessoa: não vincular.
            if ($user && ($user->email_verified_at === null || $user->google_id !== null)) {
                return redirect('/login?erro=google_conta');
            }

            if ($user) {
                $user->forceFill(['google_id' => $google->getId()])->save();
                Audit::record('user.google_linked', $user->id, subject: $user);
            } else {
                $user = new User([
                    'name' => Str::limit($google->getName() ?: Str::before($email, '@'), 120, ''),
                    'email' => $email,
                    'password' => Str::random(64), // sem senha conhecida; "Esqueci a senha" define uma
                    'timezone' => config('socialhub.default_timezone'),
                    'locale' => config('socialhub.default_locale'),
                ]);
                $user->forceFill([
                    'google_id' => $google->getId(),
                    'email_verified_at' => now(),
                    'terms_accepted_at' => now(),
                    'terms_version' => config('socialhub.terms_version'),
                ])->save();
                Audit::record('user.registered', $user->id, subject: $user);
            }
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::record('user.logged_in', $user->id, subject: $user);

        // Sem organização, o painel leva à criação da primeira.
        // Volta para a autorização de um agente, se foi de lá que a pessoa veio.
        return redirect()->intended('/painel');
    }
}
