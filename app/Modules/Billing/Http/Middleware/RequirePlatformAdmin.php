<?php

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Tenancy\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

/** Área do administrador da plataforma: enxerga todas as organizações. */
class RequirePlatformAdmin
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next)
    {
        // 404 para não revelar que a área existe.
        abort_unless($request->user()?->is_platform_admin === true, 404);

        return $this->tenant->withoutTenant(fn () => $next($request));
    }
}
