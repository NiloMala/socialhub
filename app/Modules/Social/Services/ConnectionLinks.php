<?php

namespace App\Modules\Social\Services;

use App\Models\User;
use App\Modules\Brands\Models\Brand;
use App\Modules\Insights\Services\Notifier;
use App\Modules\Social\Models\ConnectionLink;
use App\Modules\Social\Models\ConnectionLinkEvent;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Notifications\ClientConnectedNotification;
use App\Modules\Social\Providers\ConnectsByOAuth;
use App\Modules\Social\Providers\MetaGraph;
use App\Modules\Social\Providers\ProviderSession;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Closure;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** O token do link só serve para conectar contas no workspace e na marca em que foi criado. */
class ConnectionLinks
{
    public const NETWORKS = [
        'instagram' => 'Instagram', 'facebook' => 'Facebook (Páginas)', 'threads' => 'Threads', 'tiktok' => 'TikTok',
        'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest', 'bluesky' => 'Bluesky',
        'telegram' => 'Telegram',
    ];

    public const META = ['instagram', 'facebook'];

    public const SECRET = ['bluesky', 'telegram'];

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly ProviderRegistry $providers,
        private readonly AccountConnection $connection,
    ) {}

    /** available: o cliente conecta agora; pending: a plataforma ainda analisa; soon: em breve. */
    public function status(string $network): string
    {
        if (in_array($network, config('socialhub.connection_link.pending'), true)) {
            return 'pending';
        }

        if (in_array($network, config('socialhub.connection_link.soon'), true)) {
            return 'soon';
        }

        if (in_array($network, self::SECRET, true)) {
            return 'available';
        }

        if (in_array($network, self::META, true)) {
            return app(MetaGraph::class)->configured() ? 'available' : 'soon';
        }

        $provider = $this->providers->get($network);

        return $provider instanceof ConnectsByOAuth && $provider->configured() ? 'available' : 'soon';
    }

    /** @return array{0: ConnectionLink, 1: string} o token só existe aqui; no banco fica o hash */
    public function create(array $data): array
    {
        $token = Str::random(48);

        return [ConnectionLink::create($data + ['token_hash' => hash('sha256', $token)]), $token];
    }

    public function find(string $token): ?ConnectionLink
    {
        return $this->tenant->withoutTenant(
            fn () => ConnectionLink::where('token_hash', hash('sha256', $token))->first()
        );
    }

    /** Executa na organização e no workspace do link. */
    public function within(ConnectionLink $link, Closure $callback): mixed
    {
        $organization = Organization::findOrFail($link->organization_id);

        return $this->tenant->runFor($organization, function () use ($link, $callback) {
            $this->tenant->setWorkspace(Workspace::findOrFail($link->workspace_id));

            return $callback();
        });
    }

    /** ok, expired, revoked, used ou gone (workspace ou marca apagados). Chame fora de within(). */
    public function state(ConnectionLink $link): string
    {
        if ($link->revoked_at) {
            return 'revoked';
        }

        if ($link->used_at) {
            return 'used';
        }

        if ($link->expires_at->isPast()) {
            return 'expired';
        }

        $alive = $this->tenant->withoutTenant(fn () => Workspace::whereKey($link->workspace_id)->exists()
            && ($link->brand_id === null || Brand::whereKey($link->brand_id)->exists()));

        return $alive ? 'ok' : 'gone';
    }

    /**
     * Conecta ou reconecta uma conta no workspace do link. Requer within().
     *
     * @return 'connected'|'reconnected'|'elsewhere' elsewhere: a conta está em outro lugar e não é movida
     */
    public function connect(ConnectionLink $link, string $network, ProviderSession $session): string
    {
        $account = SocialAccount::where('provider', $network)->where('external_id', $session->externalId)->first();

        if ($account && $account->status !== SocialAccount::DISCONNECTED && $account->workspace_id !== $link->workspace_id) {
            return 'elsewhere';
        }

        $again = (bool) $account;
        $account ??= new SocialAccount([
            'provider' => $network, 'brand_id' => null, 'responsible_user_id' => $link->created_by,
            'display_name' => null, 'avatar_url' => null,
        ]);
        $account->fill([
            'workspace_id' => $link->workspace_id,
            'brand_id' => $link->brand_id ?? $account->brand_id,
            'auth_method' => match ($network) {
                'bluesky' => 'app_password', 'telegram' => 'bot_token', default => 'oauth',
            },
        ]);
        $this->connection->store($account, $session);
        $this->record($link, $account, $again);

        return $again ? 'reconnected' : 'connected';
    }

    /** Histórico, auditoria e aviso à equipe. Requer within(). */
    public function record(ConnectionLink $link, SocialAccount $account, bool $again): void
    {
        $link->events()->create([
            'type' => $again ? ConnectionLinkEvent::RECONNECTED : ConnectionLinkEvent::CONNECTED,
            'provider' => $account->provider, 'username' => $account->username,
        ]);
        Audit::record('account.connected', null, $link->organization_id, $account, [
            'provider' => $account->provider, 'connection_link_id' => $link->id,
        ]);

        $network = self::NETWORKS[$account->provider] ?? $account->provider;
        $name = $account->display_name ?: '@'.$account->username;
        $users = app(Notifier::class)->send(
            Permission::PostsPublish, $link->workspace_id, 'account.connected',
            "Conta conectada pelo link: {$network}", $name, '/contas/'.$account->id,
        );
        Notification::send(
            User::whereKey($users)->whereNotNull('email_verified_at')->get(),
            new ClientConnectedNotification($network, $name, $account->id),
        );
    }

    /** Link de uso único fecha depois da primeira autorização que conectou algo. */
    public function consume(ConnectionLink $link): void
    {
        if ($link->single_use) {
            $link->update(['used_at' => now()]);
        }
    }
}
