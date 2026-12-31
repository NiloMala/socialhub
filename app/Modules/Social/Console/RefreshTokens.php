<?php

namespace App\Modules\Social\Console;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Services\AccountConnection;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Console\Command;
use Throwable;

/** O token do Threads vale 60 dias e só se renova enquanto está válido. */
class RefreshTokens extends Command
{
    protected $signature = 'social:refresh-tokens';

    protected $description = 'Renova os tokens que vencem se ficarem parados';

    public function handle(TenantContext $tenant, AccountConnection $connection): int
    {
        $accounts = SocialAccount::withoutGlobalScopes()->whereIn('provider', ['threads', 'tiktok', 'pinterest'])
            ->where('status', SocialAccount::CONNECTED)
            ->whereHas('credential', fn ($q) => $q->withoutGlobalScopes()->where('updated_at', '<', now()->subDays(30)))->get();

        foreach ($accounts as $account) {
            try {
                $tenant->set(Organization::findOrFail($account->organization_id));
                $connection->refresh($account);
            } catch (Throwable $e) {
                report($e);
            } finally {
                $tenant->clear();
            }
        }

        return self::SUCCESS;
    }
}
