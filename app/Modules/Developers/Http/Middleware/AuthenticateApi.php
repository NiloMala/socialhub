<?php

namespace App\Modules\Developers\Http\Middleware;

use App\Models\User;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Developers\Services\Idempotency;
use App\Modules\Developers\Services\OAuthGrants;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * Sessão do navegador ou chave de API. Só as rotas com este middleware aceitam chaves.
 * Uso: 'api-or-session' (os dois) e 'api-or-session:key' (só chave).
 */
class AuthenticateApi extends Authenticate
{
    public function __construct(
        Factory $auth,
        private readonly TenantContext $tenant,
        private readonly Idempotency $idempotency,
    ) {
        parent::__construct($auth);
    }

    public function handle($request, Closure $next, ...$guards)
    {
        $token = (string) $request->bearerToken();
        // Chamada interna de uma ferramenta MCP: a conexão OAuth já foi validada no /mcp.
        $key = $request->attributes->get('mcp_key');

        if (! $key && str_starts_with($token, ApiKey::PREFIX)) {
            $key = $this->tenant->withoutTenant(fn () => ApiKey::query()
                ->where('token_hash', hash('sha256', $token))
                ->whereNull('revoked_at')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->first());
        } elseif (! $key && $request->is('mcp')) {
            $key = $this->fromOAuth();
        } elseif (! $key) {
            if (in_array('key', $guards, true)) {
                $this->unauthenticated($request, []);
            }

            return parent::handle($request, $next, 'web');
        }

        $user = $key ? User::find($key->created_by) : null;

        if (! $user) {
            $this->unauthenticated($request, []);
        }

        $organization = (string) $request->header('X-Organization-Id');

        if ($organization !== '' && $organization !== $key->organization_id) {
            throw new ApiException('organization_not_found', 'Organização não encontrada.', 404);
        }

        $request->headers->set('X-Organization-Id', $key->organization_id);
        $request->attributes->set('api_key', $key);

        if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinute())) {
            $this->tenant->withoutTenant(fn () => $key->forceFill(['last_used_at' => now()])->saveQuietly());
        }

        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('apikey');
        Auth::guard('apikey')->setUser($user);

        try {
            return $this->idempotency->handle($request, $key, $next);
        } finally {
            Auth::guard('apikey')->forgetUser();
            Auth::shouldUse($previous);
        }
    }

    /** Token OAuth válido só entra se a autorização daquele agente continuar de pé. */
    private function fromOAuth(): ?ApiKey
    {
        // Token do Passport é um JWT; o resto nem chega a ser verificado.
        if (substr_count((string) request()->bearerToken(), '.') !== 2) {
            return null;
        }

        $user = Auth::guard('api')->user();
        $client = $user?->token()?->oauth_client_id;

        return $client ? app(OAuthGrants::class)->for($user->id, $client) : null;
    }
}
