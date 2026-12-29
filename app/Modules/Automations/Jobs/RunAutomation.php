<?php

namespace App\Modules\Automations\Jobs;

use App\Modules\Automations\Services\Runner;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAutomation implements ShouldQueue
{
    use Queueable;

    // A geração de texto pode levar minutos. Sem repetir: cada tentativa é cobrada.
    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(
        private readonly string $organizationId,
        private readonly string $runId,
    ) {}

    public function handle(TenantContext $tenant): void
    {
        $organization = Organization::find($this->organizationId);

        if ($organization) {
            $tenant->runFor($organization, fn () => app(Runner::class)->run($this->runId));
        }
    }
}
