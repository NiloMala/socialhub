<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\BillingPayment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PlanLimits $limits,
        private readonly MercadoPago $gateway,
    ) {}

    /** Valor de uma cobrança: um mês no mensal, doze no anual. */
    public function quote(Plan $plan, string $cycle, int $brands): array
    {
        $monthly = $cycle === 'annual' ? (int) $plan->annual_price_cents : (int) $plan->price_cents;
        $discount = 0;

        if ($cycle === 'annual') {
            foreach (config('billing.volume_discounts') as $minimum => $percent) {
                if ($brands >= $minimum) {
                    $discount = $percent;
                    break;
                }
            }
        }

        $amount = (int) round($monthly * $brands * ($cycle === 'annual' ? 12 : 1) * (100 - $discount) / 100);

        return ['cycle' => $cycle, 'brands' => $brands, 'discount_percent' => $discount, 'amount_cents' => $amount];
    }

    /** @return string Endereço do Mercado Pago onde a pessoa paga. */
    public function checkout(string $organizationId, Plan $plan, string $cycle, int $brands, string $payerEmail): string
    {
        if (! config('billing.enabled') || ! $this->gateway->configured()) {
            throw new ApiException('payment_unavailable', 'A cobrança ainda não está disponível.', 503);
        }

        if (! $plan->per_brand || ! $plan->public) {
            throw new ApiException('plan_unavailable', 'Esse plano não está à venda.', 422);
        }

        if ($brands < $this->limits->used($organizationId, 'brands')) {
            throw new ApiException('brands_exceed_plan', 'Há mais marcas cadastradas do que o contratado. Aumente a quantidade ou arquive marcas.', 422);
        }

        $current = $this->limits->subscription($organizationId);

        // Evita cobrar duas vezes: trocar um contrato anual em vigor ainda é manual.
        if ($current?->status === 'active' && $current->cycle === 'annual' && $current->current_period_end?->isFuture()) {
            throw new ApiException('change_not_supported', 'Você tem um plano anual em vigor. Fale com o suporte para alterar.', 409);
        }

        $amount = $this->quote($plan, $cycle, $brands)['amount_cents'];
        $record = BillingPayment::create([
            'organization_id' => $organizationId, 'plan_id' => $plan->id, 'cycle' => $cycle,
            'brands' => $brands, 'amount_cents' => $amount,
        ]);
        $title = "SocialHub AI {$plan->name} - {$brands} marca(s)";
        $back = rtrim((string) config('app.url'), '/').'/configuracoes/assinatura?pagamento=retorno';

        if ($cycle === 'monthly') {
            $result = $this->gateway->createSubscription([
                'reason' => mb_substr($title, 0, 60),
                'external_reference' => $record->id,
                'payer_email' => $payerEmail,
                'auto_recurring' => ['frequency' => 1, 'frequency_type' => 'months', 'transaction_amount' => $amount / 100, 'currency_id' => 'BRL'],
                'back_url' => $back,
                'status' => 'pending',
            ]);
        } else {
            $result = $this->gateway->createPreference([
                'items' => [['id' => $plan->slug, 'title' => "{$title} (anual)", 'quantity' => 1, 'unit_price' => $amount / 100, 'currency_id' => 'BRL']],
                'external_reference' => $record->id,
                'back_urls' => ['success' => $back, 'pending' => $back, 'failure' => $back],
                'auto_return' => 'approved',
                'notification_url' => rtrim((string) config('app.url'), '/').'/api/v1/webhooks/mercadopago',
            ]);
        }

        $url = $result['init_point'] ?? null;

        if (! $url) {
            throw new ApiException('payment_unavailable', 'O Mercado Pago não devolveu o endereço de pagamento.', 502);
        }

        $record->update(['provider_id' => (string) ($result['id'] ?? '')]);

        return $url;
    }

    /** Pagamento avulso (anual) ou cobrança mensal, já conferidos na API do Mercado Pago. */
    public function applyPayment(array $payment): void
    {
        $record = BillingPayment::find((string) ($payment['external_reference'] ?? ''));

        if (! $record || $record->cycle !== 'annual') {
            return;
        }

        $status = (string) ($payment['status'] ?? '');
        $paymentId = (string) ($payment['id'] ?? '');

        if ($status === 'approved') {
            if ((int) round(((float) ($payment['transaction_amount'] ?? 0)) * 100) < $record->amount_cents) {
                return;
            }

            DB::transaction(function () use ($record, $paymentId) {
                $locked = BillingPayment::whereKey($record->id)->lockForUpdate()->first();

                if ($locked->status === 'pending' || $locked->status === 'rejected') {
                    $locked->update(['status' => 'approved', 'payment_id' => $paymentId, 'paid_at' => now()]);
                    $this->activate($locked, now()->addYear());
                }
            });
        } elseif (in_array($status, ['refunded', 'charged_back'], true) && $record->payment_id === $paymentId) {
            $record->update(['status' => $status]);
            $this->subscriptionOf($record->organization_id)?->update(['status' => 'canceled', 'current_period_end' => now()]);
        } elseif ($record->status === 'pending' && in_array($status, ['rejected', 'cancelled'], true)) {
            $record->update(['status' => 'rejected']);
        }
    }

    /** Situação da assinatura mensal, lida do próprio Mercado Pago. */
    public function applySubscription(array $remote): void
    {
        $record = BillingPayment::find((string) ($remote['external_reference'] ?? ''));

        if (! $record || $record->cycle !== 'monthly' || (string) ($remote['id'] ?? '') !== $record->provider_id) {
            return;
        }

        $status = (string) ($remote['status'] ?? '');

        if ($status === 'authorized') {
            $next = empty($remote['next_payment_date']) ? now()->addMonth() : Carbon::parse($remote['next_payment_date']);
            $current = $this->subscriptionOf($record->organization_id);
            $record->update(['status' => 'approved', 'paid_at' => $record->paid_at ?? now()]);

            // Cobrança atrasada não volta a "ativa" só porque a assinatura segue autorizada.
            if ($current?->provider_id === $record->provider_id && $current->status === 'past_due') {
                return;
            }

            $this->activate($record, $next);
        } elseif (in_array($status, ['cancelled', 'paused'], true)) {
            $current = $this->subscriptionOf($record->organization_id);

            if ($current?->provider_id === $record->provider_id && $current->status !== 'canceled') {
                $current->update(['status' => 'canceled']);
            }
        }
    }

    public function applyRecurringCharge(array $charge): void
    {
        $current = $this->tenant->withoutTenant(
            fn () => Subscription::where('provider_id', (string) ($charge['preapproval_id'] ?? ''))->first(),
        );

        if (! $current) {
            return;
        }

        $status = (string) ($charge['payment']['status'] ?? '');

        if ($status === 'approved') {
            $current->update(['status' => 'active', 'grace_ends_at' => null]);
            $this->applySubscription($this->gateway->subscription($current->provider_id));
        } elseif (in_array($status, ['rejected', 'cancelled'], true) && $current->status === 'active') {
            $current->update(['status' => 'past_due', 'grace_ends_at' => now()->addDays((int) config('billing.grace_days'))]);
        }
    }

    /** Consulta a assinatura mensal em aberto, para não depender só do webhook. */
    public function sync(string $organizationId): void
    {
        if (! $this->gateway->configured()) {
            return;
        }

        $ids = BillingPayment::where('organization_id', $organizationId)->where('cycle', 'monthly')
            ->whereNotNull('provider_id')->where('created_at', '>', now()->subDays(90))
            ->where('status', 'pending')->latest()->limit(3)->pluck('provider_id');

        if ($current = $this->subscriptionOf($organizationId)?->provider_id) {
            $ids->push($current);
        }

        foreach ($ids->unique() as $id) {
            $this->applySubscription($this->gateway->subscription($id));
        }
    }

    public function cancel(string $organizationId, string $userId): void
    {
        $current = $this->subscriptionOf($organizationId);

        if (! $current || $current->status === 'canceled' || $current->status === 'trialing') {
            throw new ApiException('nothing_to_cancel', 'Não há assinatura paga para cancelar.', 409);
        }

        if ($current->cycle === 'monthly' && $current->provider_id) {
            $this->gateway->updateSubscription($current->provider_id, ['status' => 'cancelled']);
        }

        // Acesso até o fim do período já pago.
        $current->update(['status' => 'canceled']);
        Audit::record('subscription.canceled', $userId, $organizationId);
    }

    private function activate(BillingPayment $record, Carbon $until): void
    {
        $current = $this->subscriptionOf($record->organization_id);
        $previous = $current?->provider_id;
        $provider = $record->cycle === 'monthly' ? $record->provider_id : null;

        $this->tenant->withoutTenant(fn () => Subscription::updateOrCreate(
            ['organization_id' => $record->organization_id],
            [
                'plan_id' => $record->plan_id, 'status' => 'active', 'cycle' => $record->cycle, 'brands' => $record->brands,
                'provider_id' => $provider, 'current_period_end' => $until, 'trial_ends_at' => null, 'grace_ends_at' => null,
            ],
        ));

        // Troca de contrato: encerra a mensalidade anterior para não cobrar em dobro.
        if ($previous && $previous !== $provider) {
            $this->gateway->updateSubscription($previous, ['status' => 'cancelled']);
        }

        if ($previous !== $provider || $record->cycle === 'annual') {
            Audit::record('subscription.activated', null, $record->organization_id, metadata: [
                'plan_id' => $record->plan_id, 'cycle' => $record->cycle, 'brands' => $record->brands,
            ]);
        }
    }

    private function subscriptionOf(string $organizationId): ?Subscription
    {
        return $this->limits->subscription($organizationId);
    }
}
