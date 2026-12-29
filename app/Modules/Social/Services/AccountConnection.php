<?php

namespace App\Modules\Social\Services;

use App\Modules\Developers\Services\Webhooks;
use App\Modules\Insights\Services\Notifier;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Providers\ProviderSession;
use App\Modules\Tenancy\Enums\Permission;
use App\Support\Http\ApiException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AccountConnection
{
    public function __construct(private readonly ProviderRegistry $providers) {}

    /** Grava a sessão e os dados do perfil em uma conta nova ou existente. */
    public function store(SocialAccount $account, ProviderSession $session): SocialAccount
    {
        $profile = $this->providers->get($account->provider)->profile($session);

        return DB::transaction(function () use ($account, $session, $profile) {
            $account->fill([
                'external_id' => $session->externalId,
                'username' => $session->username,
                'status' => SocialAccount::CONNECTED,
                'connected_at' => now(),
                'last_verified_at' => now(),
            ] + $profile)->save();

            $this->saveTokens($account, $session);
            $this->emit($account, 'account.connected');

            return $account;
        });
    }

    /** O token de renovação é de uso único: a trava evita duas renovações simultâneas. */
    public function refresh(SocialAccount $account): SocialAccount
    {
        return Cache::lock('social-refresh:'.$account->id, 30)->block(10, function () use ($account) {
            $account->refresh();
            $credential = $account->credential()->first();

            if (! $credential) {
                throw new ApiException('account_disconnected', 'Conta desconectada. Reconecte para continuar.', 409);
            }

            try {
                $session = $this->providers->get($account->provider)
                    ->refresh($credential->refresh_token, $credential->service_url);
            } catch (ProviderException $e) {
                if (! in_array($e->errorCode, ['provider_auth_failed', 'provider_account_unavailable'], true)) {
                    throw $e;
                }

                $account->update(['status' => SocialAccount::EXPIRED, 'last_verified_at' => now()]);
                app(Notifier::class)->send(Permission::AccountsManage, $account->workspace_id, 'account.expired',
                    "A conexão de @{$account->username} expirou", 'Reconecte para voltar a publicar.',
                    '/contas/'.$account->id, [$account->responsible_user_id]);

                return $account;
            }

            $this->saveTokens($account, $session);
            $account->update([
                'username' => $session->username,
                'status' => SocialAccount::CONNECTED,
                'last_verified_at' => now(),
            ]);

            return $account;
        });
    }

    public function session(SocialAccount $account): ProviderSession
    {
        $credential = $account->credential()->first();

        if (! $credential || $account->status !== SocialAccount::CONNECTED) {
            throw new ApiException('account_disconnected', 'Conta desconectada ou expirada. Reconecte para continuar.', 409);
        }

        return new ProviderSession(
            $account->external_id, $account->username,
            $credential->access_token, $credential->refresh_token, $credential->service_url,
        );
    }

    public function disconnect(SocialAccount $account): void
    {
        if ($credential = $account->credential()->first()) {
            try {
                $this->providers->get($account->provider)->revoke($credential->refresh_token, $credential->service_url);
            } catch (ProviderException $e) {
                report($e); // a desconexão local acontece mesmo se a rede não responder
            }

            $credential->delete();
        }

        $account->update(['status' => SocialAccount::DISCONNECTED]);
        $this->emit($account, 'account.disconnected');
    }

    private function saveTokens(SocialAccount $account, ProviderSession $session): void
    {
        $account->credential()->updateOrCreate([], [
            'access_token' => $session->accessToken,
            'refresh_token' => $session->refreshToken,
            'service_url' => $session->serviceUrl,
        ]);
    }

    private function emit(SocialAccount $account, string $event): void
    {
        app(Webhooks::class)->emit($account->organization_id, $event, [
            'account_id' => $account->id, 'provider' => $account->provider, 'username' => $account->username,
        ]);
    }
}
