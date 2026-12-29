<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso: ->middleware('permission:organization.update') */
class RequirePermission
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $required = Permission::from($permission);
        abort_unless($this->tenant->membership()?->can($required) ?? false, 403);

        // Por chave de API vale a interseção: papel do criador e escopos da chave.
        $key = $request->attributes->get('api_key');
        abort_if($key && ! $key->allows($required), 403);

        return $next($request);
    }
}
