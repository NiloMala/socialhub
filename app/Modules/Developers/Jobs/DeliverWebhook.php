<?php

namespace App\Modules\Developers\Jobs;

use App\Modules\Developers\Services\Webhooks;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $organizationId,
        private readonly string $deliveryId,
    ) {}

    public function handle(TenantContext $tenant, Webhooks $webhooks): void
    {
        $organization = Organization::find($this->organizationId);

        if ($organization) {
            $tenant->runFor($organization, fn () => $webhooks->deliver($this->deliveryId));
        }
    }
}
