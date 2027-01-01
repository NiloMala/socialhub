<?php

namespace App\Modules\Social\Services;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Providers\FacebookProvider;
use App\Modules\Social\Providers\InstagramProvider;
use App\Modules\Social\Providers\MetaGraph;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Closure;

/** Depois do login, conecta as Páginas autorizadas e os Instagram vinculados a elas. */
class MetaConnector
{
    public function __construct(
        private readonly MetaGraph $graph,
        private readonly AccountConnection $connection,
        private readonly FacebookProvider $facebook,
        private readonly InstagramProvider $instagram,
    ) {}

    /**
     * Requer TenantContext.
     *
     * @param  list<string>  $only  redes que podem ser conectadas
     * @param  ?Closure(SocialAccount, bool): void  $connected  substitui a auditoria padrão (link do cliente)
     * @return array{connected: int, limited: bool, elsewhere: int}
     */
    public function connectAll(#[\SensitiveParameter] string $userToken, string $workspaceId, ?string $brandId, ?string $userId, array $only = ['facebook', 'instagram'], ?Closure $connected = null): array
    {
        $pages = $this->graph->get('me/accounts', $userToken, ['fields' => 'id,name,access_token', 'limit' => 100])['data'] ?? [];
        $result = ['connected' => 0, 'limited' => false, 'elsewhere' => 0];

        foreach ($pages as $page) {
            if (! is_string($page['id'] ?? null) || ! is_string($page['access_token'] ?? null)) {
                continue;
            }

            $info = $this->graph->get($page['id'], $page['access_token'], [
                'fields' => 'username,picture{url},instagram_business_account{id,username,name,profile_picture_url}',
            ]);

            $found = [[$this->facebook, $page['id'], $info['username'] ?? $page['id'], $page['name'] ?? null, $info['picture']['data']['url'] ?? null]];

            if (is_string($ig = $info['instagram_business_account']['id'] ?? null)) {
                $data = $info['instagram_business_account'];
                $found[] = [$this->instagram, $ig, $data['username'] ?? $ig, $data['name'] ?? null, $data['profile_picture_url'] ?? null];
            }

            foreach ($found as [$provider, $externalId, $username, $name, $avatar]) {
                if (! in_array($provider->key(), $only, true)) {
                    continue;
                }

                $account = SocialAccount::query()->where('provider', $provider->key())->where('external_id', $externalId)->first();

                // Uma conta em outro workspace continua lá; não é movida em silêncio.
                if ($account && $account->status !== SocialAccount::DISCONNECTED && $account->workspace_id !== $workspaceId) {
                    $result['elsewhere']++;

                    continue;
                }

                $again = (bool) $account;
                $account ??= new SocialAccount([
                    'provider' => $provider->key(), 'brand_id' => null, 'responsible_user_id' => $userId,
                ]);
                $account->fill([
                    'workspace_id' => $workspaceId,
                    'brand_id' => $brandId ?? $account->brand_id,
                    'auth_method' => 'oauth',
                    'display_name' => $name ? mb_substr($name, 0, 190) : null,
                    'avatar_url' => is_string($avatar) && str_starts_with($avatar, 'https://') && strlen($avatar) <= 2000 ? $avatar : null,
                ]);

                try {
                    $this->connection->store($account, $provider->session($externalId, $username, $page['access_token']));
                } catch (ApiException $e) {
                    if ($e->errorCode !== 'plan_limit_reached') {
                        throw $e;
                    }
                    $result['limited'] = true;

                    continue;
                }

                if ($connected) {
                    $connected($account, $again);
                } else {
                    Audit::record('account.connected', $userId, $account->organization_id, $account, ['provider' => $account->provider]);
                }
                $result['connected']++;
            }
        }

        return $result;
    }
}
