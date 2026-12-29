<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\EndSessions;
use App\Modules\Identity\Http\Resources\MeResource;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Support\Audit\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MeController
{
    public function show(Request $request): MeResource
    {
        return new MeResource($request->user());
    }

    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'locale' => ['sometimes', 'required', Rule::in(config('socialhub.locales'))],
            'timezone' => ['sometimes', 'required', 'string', 'timezone:all_with_bc'],
        ]);

        $request->user()->update($data);

        return new UserResource($request->user());
    }

    public function password(Request $request, EndSessions $endSessions): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password']])->save();
        $request->session()->regenerate();
        $endSessions->handle($user, $request->session()->getId());
        Audit::record('user.password_changed', $user->id, subject: $user);

        return response()->noContent();
    }
}
