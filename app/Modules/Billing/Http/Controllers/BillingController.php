<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class BillingController
{
    public function plans(): JsonResponse
    {
        return new JsonResponse(['data' => Plan::where('public', true)->orderBy('position')->get()
            ->map(fn (Plan $p) => $p->present())]);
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
            'usage' => $usage,
        ]]);
    }
}
