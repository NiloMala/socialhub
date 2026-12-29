<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Ativa a organização do header X-Organization-Id se o usuário for membro. */
class ResolveOrganization
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) $request->header('X-Organization-Id');

        if ($id === '') {
            throw new ApiException('organization_required', 'Selecione uma organização.', 400);
        }

        $member = Str::isUlid($id)
            ? OrganizationMember::with('organization')
                ->where('organization_id', $id)
                ->where('user_id', $request->user()->getKey())
                ->first()
            : null;

        // Mesma resposta para "não existe" e "não é membro".
        if (! $member) {
            throw new ApiException('organization_not_found', 'Organização não encontrada.', 404);
        }

        $this->tenant->set($member->organization, $member);

        try {
            return $next($request);
        } finally {
            $this->tenant->clear();
        }
    }
}
