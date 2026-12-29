<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Support\Http\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sem origem autorizada o Sanctum não abre sessão, e login por cookie não funciona. */
class RequireStatefulOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            throw new ApiException('stateful_origin_required', 'Origem não autorizada.', 403);
        }

        return $next($request);
    }
}
