<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BillingController
{
    public function plans(): JsonResponse
    {
        return new JsonResponse(['data' => Plan::where('public', true)
            // Os planos por marca só aparecem com a cobrança ligada.
            ->when(! config('billing.enabled'), fn ($q) => $q->where('per_brand', false))
            ->orderBy('position')->get()
            ->map(fn (Plan $p) => $p->present())]);
    }

    public function quote(Request $request, TenantContext $tenant, PlanLimits $limits, BillingService $billing): JsonResponse
    {
        [$plan, $cycle, $brands] = $this->choice($request);

        return new JsonResponse(['data' => $billing->quote($plan, $cycle, $brands)]);
    }

    public function checkout(Request $request, TenantContext $tenant, BillingService $billing): JsonResponse
    {
        [$plan, $cycle, $brands] = $this->choice($request);
        $data = $request->validate(['payer_email' => ['nullable', 'email', 'max:190']]);
        $url = $billing->checkout($tenant->organization()->id, $plan, $cycle, $brands, $data['payer_email'] ?? $request->user()->email);

        return new JsonResponse(['data' => ['checkout_url' => $url]]);
    }

    public function sync(TenantContext $tenant, PlanLimits $limits, BillingService $billing): JsonResponse
    {
        $billing->sync($tenant->organization()->id);

        return $this->show($tenant, $limits);
    }

    public function cancel(Request $request, TenantContext $tenant, PlanLimits $limits, BillingService $billing): JsonResponse
    {
        $billing->cancel($tenant->organization()->id, $request->user()->id);

        return $this->show($tenant, $limits);
    }

    private function choice(Request $request): array
    {
        $data = $request->validate([
            'plan_id' => ['required', 'string', Rule::exists('plans', 'id')->where('per_brand', true)->where('public', true)],
            'cycle' => ['required', Rule::in(['monthly', 'annual'])],
            'brands' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        return [Plan::findOrFail($data['plan_id']), $data['cycle'], (int) $data['brands']];
    }

    public function show(TenantContext $tenant, PlanLimits $limits): JsonResponse
    {
        $id = $tenant->organization()->id;
        $plan = $limits->plan($id);
        $usage = [];

        foreach (['workspaces', 'brands', 'social_accounts', 'members', 'posts_per_month', 'storage_mb', 'api_keys'] as $name) {
            $usage[$name] = ['used' => $limits->used($id, $name), 'limit' => $limits->limit($id, $name)];
        }

        return new JsonResponse(['data' => [
            'plan' => $plan?->present(),
            'subscription' => $limits->subscription($id)?->present(),
            'billing_enabled' => (bool) config('billing.enabled'),
            'usage' => $usage,
        ]]);
    }
}
