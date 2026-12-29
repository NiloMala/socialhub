<?php

namespace App\Modules\Posts\Jobs;

use App\Modules\Posts\Services\Publisher;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** As novas tentativas são controladas no banco, não pela fila. */
class PublishTarget implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Vídeo pode levar vários minutos para a rede processar. */
    public int $timeout = 600;

    public function __construct(public readonly string $organizationId, public readonly string $targetId) {}

    public function handle(TenantContext $tenant, Publisher $publisher): void
    {
        if (! $organization = Organization::find($this->organizationId)) {
            return;
        }

        $tenant->runFor($organization, fn () => $publisher->publish($this->targetId));
    }
}
