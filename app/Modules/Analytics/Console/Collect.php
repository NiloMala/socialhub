<?php

namespace App\Modules\Analytics\Console;

use App\Modules\Analytics\Jobs\CollectMetrics;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Console\Command;

class Collect extends Command
{
    protected $signature = 'analytics:collect';

    protected $description = 'Enfileira a coleta de métricas das contas conectadas';

    public function handle(TenantContext $tenant): int
    {
        $accounts = $tenant->withoutTenant(fn () => SocialAccount::where('status', SocialAccount::CONNECTED)
            ->get(['id', 'organization_id']));

        foreach ($accounts as $account) {
            CollectMetrics::dispatch($account->organization_id, $account->id);
        }

        return self::SUCCESS;
    }
}
