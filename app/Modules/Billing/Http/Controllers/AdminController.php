<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Models\User;
use App\Modules\Ai\Models\AiGeneration;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Developers\Models\WebhookDelivery;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Posts\Models\PostTarget;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Models\Organization;
use App\Support\Audit\Audit;
use App\Support\Audit\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Todas as rotas passam por RequirePlatformAdmin. */
class AdminController
{
    public function __construct(private readonly PlanLimits $limits) {}

    public function overview(): JsonResponse
    {
        $month = now()->startOfMonth();
        $targets = PostTarget::where('updated_at', '>=', $month)->whereIn('status', ['published', 'failed'])
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $done = (int) $targets->sum();
        $active = Subscription::with('plan')->where('status', 'active')->get();
        $priced = $active->filter(fn (Subscription $s) => $s->plan->price_cents !== null);

        return new JsonResponse(['data' => [
            'organizations' => Organization::count(),
            'users' => User::count(),
            'subscriptions' => Subscription::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            // Soma dos preços das assinaturas ativas; não é dinheiro recebido.
            'mrr_cents' => $priced->isEmpty() ? null : (int) $priced->sum(fn ($s) => $s->plan->price_cents),
            'social_accounts_connected' => SocialAccount::where('status', SocialAccount::CONNECTED)->count(),
            'publications_published_month' => (int) ($targets['published'] ?? 0),
            'publications_failed_month' => (int) ($targets['failed'] ?? 0),
            'success_rate' => $done ? round(($targets['published'] ?? 0) / $done, 4) : null,
            'ai_cost_usd_month' => round((int) AiGeneration::where('created_at', '>=', $month)->sum('cost_usd_micros') / 1e6, 4),
            'storage_bytes' => (int) MediaAsset::sum('size'),
            'queue_pending' => DB::table('jobs')->count(),
            'queue_failed' => DB::table('failed_jobs')->count(),
            'webhooks_failed_month' => WebhookDelivery::where('status', 'failed')->where('created_at', '>=', $month)->count(),
        ]]);
    }

    public function organizations(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:120'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) ($data['search'] ?? ''));
        $page = Organization::query()
            ->when($search !== '', fn ($q) => $q->whereRaw("name like ? escape '!'", ["%{$search}%"]))
            ->orderByDesc('id')->paginate(20);

        return new JsonResponse([
            'data' => collect($page->items())->map($this->present(...)),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function subscribe(Request $request, string $organization): JsonResponse
    {
        $model = Organization::findOrFail($organization);
        $data = $request->validate([
            'plan_id' => ['required', 'string', Rule::exists('plans', 'id')],
            'status' => ['required', Rule::in(Subscription::STATUSES)],
            'trial_ends_at' => ['nullable', 'date', 'required_if:status,trialing'],
            'current_period_end' => ['nullable', 'date'],
            'grace_ends_at' => ['nullable', 'date'],
        ]);

        Subscription::updateOrCreate(['organization_id' => $model->id], $data + [
            'trial_ends_at' => null, 'current_period_end' => null, 'grace_ends_at' => null,
        ]);
        Audit::record('subscription.updated', $request->user()->id, $model->id, metadata: [
            'plan_id' => $data['plan_id'], 'status' => $data['status'],
        ]);

        return new JsonResponse(['data' => $this->present($model)]);
    }

    public function plans(): JsonResponse
    {
        return new JsonResponse(['data' => Plan::orderBy('position')->get()->map(fn (Plan $p) => $p->present())]);
    }

    public function updatePlan(Request $request, string $plan): JsonResponse
    {
        $model = Plan::findOrFail($plan);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:60'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'price_cents' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'public' => ['sometimes', 'boolean'],
            'limits' => ['sometimes', 'array:'.implode(',', Plan::LIMITS)],
            'limits.*' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);
        $model->update($data);
        Audit::record('plan.updated', $request->user()->id, subject: $model);

        return new JsonResponse(['data' => $model->present()]);
    }

    public function audit(Request $request): JsonResponse
    {
        $data = $request->validate(['organization_id' => ['nullable', 'string'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $page = AuditLog::query()
            ->when($data['organization_id'] ?? null, fn ($q, $id) => $q->where('organization_id', $id))
            ->orderByDesc('id')->paginate(50);

        return new JsonResponse([
            'data' => collect($page->items())->map(fn (AuditLog $log) => [
                'id' => $log->id, 'action' => $log->action, 'organization_id' => $log->organization_id,
                'user_id' => $log->user_id, 'subject_type' => $log->subject_type, 'subject_id' => $log->subject_id,
                'created_at' => $log->created_at->toIso8601ZuluString(),
            ]),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
        ]);
    }

    private function present(Organization $organization): array
    {
        $subscription = $this->limits->subscription($organization->id);

        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'created_at' => $organization->created_at->toIso8601ZuluString(),
            'plan' => $this->limits->plan($organization->id)?->only(['id', 'slug', 'name']),
            'subscription' => $subscription?->present(),
            'members' => $this->limits->used($organization->id, 'members'),
            'social_accounts' => $this->limits->used($organization->id, 'social_accounts'),
            'storage_mb' => $this->limits->used($organization->id, 'storage_mb'),
            'ai_cost_usd_month' => round((int) AiGeneration::where('organization_id', $organization->id)
                ->where('created_at', '>=', now()->startOfMonth())->sum('cost_usd_micros') / 1e6, 4),
        ];
    }
}
