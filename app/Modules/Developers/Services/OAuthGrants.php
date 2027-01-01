<?php

namespace App\Modules\Developers\Services;

use App\Models\User;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

/**
 * O que uma conexão por login (OAuth) pode fazer. O token só prova quem é; organização e
 * permissões vêm deste registro, o mesmo tipo das chaves de API: mesmas regras e revogação.
 */
class OAuthGrants
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function for(string $userId, string $clientId): ?ApiKey
    {
        return $this->tenant->withoutTenant(fn () => ApiKey::query()
            ->where('oauth_client_id', $clientId)
            ->where('created_by', $userId)
            ->whereNull('revoked_at')
            ->orderByDesc('id')
            ->first());
    }

    /**
     * @param  list<string>  $workspaceIds
     * @param  list<Permission>  $permissions
     */
    public function grant(User $user, Organization $organization, array $workspaceIds, string $clientId, string $name, array $permissions): ApiKey
    {
        return DB::transaction(function () use ($user, $organization, $workspaceIds, $clientId, $name, $permissions) {
            // Autorizar de novo substitui a permissão anterior deste agente.
            $this->tenant->withoutTenant(fn () => ApiKey::query()
                ->where('oauth_client_id', $clientId)->where('created_by', $user->id)->whereNull('revoked_at')
                ->update(['revoked_at' => now()]));

            $key = $this->tenant->runFor($organization, fn () => ApiKey::create([
                'created_by' => $user->id,
                'name' => Str::limit($name, 70, '').' (login)',
                'prefix' => 'oauth',
                'token_hash' => hash('sha256', Str::random(64)), // nunca usado: o acesso é pelo token OAuth
                'scopes' => array_map(fn (Permission $p) => $p->value, $permissions),
            ]));
            $key->forceFill(['oauth_client_id' => $clientId])->save();
            $key->setWorkspaces($workspaceIds);
            Audit::record('oauth.authorized', $user->id, $organization->id, $key);

            return $key;
        });
    }

    /** Revogar no painel derruba também os tokens já entregues. */
    public function revokeTokens(ApiKey $key): void
    {
        if (! $key->oauth_client_id) {
            return;
        }

        $tokens = Passport::token()->newQuery()->where('client_id', $key->oauth_client_id)->where('user_id', $key->created_by);
        Passport::refreshToken()->newQuery()->whereIn('access_token_id', (clone $tokens)->pluck('id'))->update(['revoked' => true]);
        $tokens->update(['revoked' => true]);
    }
}
