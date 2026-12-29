<?php

namespace App\Modules\Developers\Console;

use App\Modules\Developers\Jobs\DeliverWebhook;
use App\Modules\Developers\Models\WebhookDelivery;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeliverDue extends Command
{
    protected $signature = 'webhooks:deliver-due';

    protected $description = 'Reenfileira entregas de webhook pendentes e limpa registros antigos';

    public function handle(TenantContext $tenant): int
    {
        $due = $tenant->withoutTenant(function () {
            // Entrega presa por um worker que caiu volta para a fila.
            WebhookDelivery::where('status', 'sending')->where('updated_at', '<', now()->subMinutes(10))
                ->update(['status' => 'pending', 'next_attempt_at' => now()]);
            WebhookDelivery::where('created_at', '<', now()->subDays(30))->delete();

            return WebhookDelivery::where('status', 'pending')->where('next_attempt_at', '<=', now()->subMinute())
                ->limit(500)->get(['id', 'organization_id']);
        });
        DB::table('idempotency_keys')->where('created_at', '<', now()->subDay())->delete();

        foreach ($due as $delivery) {
            DeliverWebhook::dispatch($delivery->organization_id, $delivery->id);
        }

        return self::SUCCESS;
    }
}
