<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ativa o workspace do header X-Workspace-Id dentro da organização ativa. */
class ResolveWorkspace
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) $request->header('X-Workspace-Id');

        if ($id === '') {
            throw new ApiException('workspace_required', 'Selecione um workspace.', 400);
        }

        // O escopo do model já limita à organização ativa.
        $workspace = Workspace::find($id);

        // Sem acesso é igual a inexistente.
        if (! $workspace || ! $this->tenant->membership()?->canAccessWorkspace($workspace->id)) {
            throw new ApiException('workspace_not_found', 'Workspace não encontrado.', 404);
        }

        $this->tenant->setWorkspace($workspace);

        return $next($request);
    }
}
