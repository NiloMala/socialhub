<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Models\User;
use App\Modules\Identity\Http\Resources\MeResource;
use App\Modules\Tenancy\Actions\CreateOrganization;
use App\Support\Audit\Audit;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController
{
    private const MAX_FAILURES = 5;

    public function register(Request $request, CreateOrganization $createOrganization): JsonResponse
    {
        $this->normalizeEmail($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::defaults()],
            'organization_name' => ['required', 'string', 'min:2', 'max:120'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all_with_bc'],
            'terms_accepted' => ['required', 'accepted'],
        ]);

        $user = DB::transaction(function () use ($data, $createOrganization) {
            $timezone = $data['timezone'] ?? config('socialhub.default_timezone');

            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'timezone' => $timezone,
                'locale' => config('socialhub.default_locale'),
            ]);
            $user->forceFill(['terms_accepted_at' => now(), 'terms_version' => config('socialhub.terms_version'), 'last_login_at' => now()])->save();

            $createOrganization->handle($user, $data['organization_name'], $timezone);
            Audit::record('user.registered', $user->id, subject: $user);

            return $user;
        });

        event(new Registered($user)); // dispara o e-mail de verificação

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new MeResource($user->refresh()))->response()->setStatusCode(201);
    }

    public function login(Request $request): MeResource
    {
        $this->normalizeEmail($request);

        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $key = 'login:'.hash('sha256', $data['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES)) {
            throw new ThrottleRequestsException(headers: ['Retry-After' => RateLimiter::availableIn($key)]);
        }

        $credentials = ['email' => $data['email'], 'password' => $data['password']];

        if (! Auth::guard('web')->attempt($credentials, (bool) ($data['remember'] ?? false))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::guard('web')->user();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::record('user.logged_in', $user->id, subject: $user);

        return new MeResource($user);
    }

    public function logout(Request $request): Response
    {
        $userId = $request->user()->id;

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Audit::record('user.logged_out', $userId);

        return response()->noContent();
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }
}
