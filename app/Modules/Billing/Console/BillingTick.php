<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Insights\Services\Notifier;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Avisos do fim do teste e conferência das mensalidades. */
class BillingTick extends Command
{
    protected $signature = 'billing:tick';

    protected $description = 'Avisa o fim do período de teste e confere as assinaturas';

    public function handle(TenantContext $tenant, BillingService $billing, Notifier $notifier): int
    {
        if (! config('billing.enabled')) {
            return self::SUCCESS;
        }

        $all = $tenant->withoutTenant(fn () => Subscription::query()->get());

        foreach ($all as $subscription) {
            try {
                if ($subscription->status === 'trialing') {
                    $this->warnTrial($subscription, $tenant, $notifier);
                } elseif ($subscription->cycle === 'monthly' && $subscription->provider_id) {
                    $billing->sync($subscription->organization_id);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return self::SUCCESS;
    }

    private function warnTrial(Subscription $subscription, TenantContext $tenant, Notifier $notifier): void
    {
        $days = (int) ceil(now()->diffInDays($subscription->trial_ends_at, false));
        // Etapas: 1 = faltam 3 dias, 2 = acaba amanhã, 3 = acabou.
        $step = match (true) {
            $days <= 0 => 3, $days <= 1 => 2, $days <= 3 => 1, default => 0
        };

        if ($step <= $subscription->trial_notice) {
            return;
        }

        $title = [1 => 'Faltam 3 dias para o fim do teste', 2 => 'Seu teste acaba amanhã', 3 => 'Seu teste terminou'][$step];
        $body = $step === 3
            ? 'Assine para voltar a publicar e agendar. Seus dados continuam disponíveis para consulta.'
            : 'Escolha um plano para continuar publicando sem interrupção.';

        $tenant->runFor(Organization::findOrFail($subscription->organization_id), function () use ($subscription, $notifier, $title, $body) {
            $workspace = Workspace::query()->value('id');

            if ($workspace) {
                $notifier->send(Permission::BillingManage, $workspace, 'billing.trial', $title, $body, '/configuracoes/assinatura');
            }

            foreach (OrganizationMember::where('organization_id', $subscription->organization_id)->with('user')->get() as $member) {
                if ($member->can(Permission::BillingManage)) {
                    Mail::raw("{$body}\n\n".rtrim((string) config('app.url'), '/').'/configuracoes/assinatura',
                        fn ($message) => $message->to($member->user->email)->subject($title));
                }
            }
        });

        $subscription->update(['trial_notice' => $step]);
    }
}
