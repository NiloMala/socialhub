<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Posts\Models\PostTarget;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Social\Providers\ProvidesMetrics;
use App\Modules\Social\Services\AccountConnection;
use App\Modules\Social\Services\ProviderRegistry;
use Illuminate\Support\Facades\DB;

/** Requer o TenantContext. Um registro por dia; coletar de novo atualiza o do dia. */
class Collector
{
    /** Publicações mais antigas que isso param de ser atualizadas. */
    private const DAYS = 90;

    public function __construct(
        private readonly AccountConnection $connection,
        private readonly ProviderRegistry $providers,
    ) {}

    public function collect(SocialAccount $account): void
    {
        $provider = $this->providers->get($account->provider);

        if (! $provider instanceof ProvidesMetrics || $account->status !== SocialAccount::CONNECTED) {
            return;
        }

        $targets = PostTarget::where('social_account_id', $account->id)->where('status', 'published')
            ->where('published_at', '>=', now()->subDays(self::DAYS))->whereNotNull('external_id')
            ->orderByDesc('published_at')->limit(500)->pluck('id', 'external_id');
        $fetch = fn (SocialAccount $a) => [
            $provider->accountMetrics($this->connection->session($a)),
            $targets->isEmpty() ? [] : $provider->postMetrics($this->connection->session($a), $targets->keys()->all()),
        ];

        try {
            [$profile, $posts] = $fetch($account);
        } catch (ProviderException $e) {
            if ($e->errorCode !== 'provider_auth_failed') {
                throw $e;
            }
            [$profile, $posts] = $fetch($this->connection->refresh($account));
        }

        $day = now()->toDateString();
        $organization = $account->organization_id;
        DB::table('account_snapshots')->upsert(
            [$profile + ['organization_id' => $organization, 'social_account_id' => $account->id, 'day' => $day]],
            ['social_account_id', 'day'], array_keys($profile),
        );

        $rows = [];
        foreach ($posts as $uri => $metrics) {
            if (isset($targets[$uri])) {
                $rows[] = $metrics + ['organization_id' => $organization, 'post_target_id' => $targets[$uri], 'day' => $day];
            }
        }

        if ($rows !== []) {
            DB::table('post_snapshots')->upsert($rows, ['post_target_id', 'day'], ['likes', 'replies', 'reposts', 'quotes', 'bookmarks']);
        }
    }
}
