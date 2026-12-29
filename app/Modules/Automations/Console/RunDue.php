<?php

namespace App\Modules\Automations\Console;

use App\Modules\Automations\Models\Automation;
use App\Modules\Automations\Models\AutomationRun;
use App\Modules\Automations\Services\Runner;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Console\Command;

class RunDue extends Command
{
    protected $signature = 'automations:run-due';

    protected $description = 'Dispara as automações no horário';

    public function handle(TenantContext $tenant, Runner $runner): int
    {
        $due = $tenant->withoutTenant(function () {
            // Rodada interrompida no meio não fica "em execução" para sempre.
            AutomationRun::whereIn('status', ['queued', 'running'])->where('updated_at', '<', now()->subHour())
                ->update(['status' => 'failed', 'error' => 'Execução interrompida.', 'finished_at' => now()]);

            return Automation::with('organization')->where('active', true)->where('next_run_at', '<=', now())->limit(200)->get();
        });

        foreach ($due as $automation) {
            $tenant->runFor($automation->organization, function () use ($automation, $runner) {
                // Avança o horário antes: dois agendadores não disparam a mesma rodada.
                $claimed = Automation::whereKey($automation->id)->where('next_run_at', $automation->next_run_at)
                    ->update(['next_run_at' => $automation->nextRun($automation->organization->timezone)]);

                if ($claimed) {
                    $runner->queue($automation);
                }
            });
        }

        return self::SUCCESS;
    }
}
