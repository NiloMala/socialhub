<?php

namespace App\Modules\Privacy\Http\Controllers;

use App\Modules\Privacy\Services\DataExport;
use App\Modules\Privacy\Services\Erasure;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PrivacyController
{
    public function export(Request $request, DataExport $export): JsonResponse
    {
        $this->confirm($request);
        Audit::record('account.exported', $request->user()->id);

        return new JsonResponse(['data' => $export->for($request->user())], 200, [
            'Content-Disposition' => 'attachment; filename="meus-dados.json"',
        ]);
    }

    public function destroyAccount(Request $request, Erasure $erasure): Response
    {
        $this->confirm($request);
        $erasure->deleteUser($request->user());
        // logout() regravaria o usuário excluído ao renovar o token "lembrar".
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function destroyOrganization(Request $request, TenantContext $tenant, Erasure $erasure): Response
    {
        abort_unless($tenant->membership()->role === Role::Owner, 403);
        $this->confirm($request);
        $organization = $tenant->organization();

        if ($request->input('name') !== $organization->name) {
            throw ValidationException::withMessages(['name' => ['Digite o nome exato da organização.']]);
        }

        $erasure->deleteOrganization($organization, $request->user()->id);

        return response()->noContent();
    }

    private function confirm(Request $request): void
    {
        $request->validate(['password' => ['required', 'string', 'current_password:web']]);
    }
}
