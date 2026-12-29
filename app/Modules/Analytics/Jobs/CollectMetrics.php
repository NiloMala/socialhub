<?php

namespace App\Modules\Analytics\Jobs;

use App\Modules\Analytics\Services\Collector;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Providers\ProviderException;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CollectMetrics implements ShouldQueue
{
    use Queueable;

    public int $tries = 1; // a próxima rodada tenta de novo

    public function __construct(
        private readonly string $organizationId,
        private readonly string $accountId,
    ) {}

    public function handle(TenantContext $tenant): void
    {
        $organization = Organization::find($this->organizationId);

        if (! $organization) {
            return;
        }

        $tenant->runFor($organization, function () {
            $account = SocialAccount::find($this->accountId);

            try {
                if ($account) {
                    app(Collector::class)->collect($account);
                }
            } catch (ProviderException $e) {
                Log::warning('Métricas não coletadas.', ['account' => $this->accountId, 'code' => $e->errorCode]);
            }
        });
    }
}
