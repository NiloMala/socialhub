<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Brands\Models\Brand;
use App\Modules\Developers\Models\ApiKey;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Posts\Models\Post;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Http\ApiException;

class PlanLimits
{
    private const PER_BRAND = ['social_accounts', 'posts_per_month', 'storage_mb', 'ai_generations'];

    public function __construct(private readonly TenantContext $tenant) {}

    public function subscription(string $organizationId): ?Subscription
    {
        return $this->tenant->withoutTenant(
            fn () => Subscription::with('plan')->where('organization_id', $organizationId)->first(),
        );
    }

    public function plan(string $organizationId): ?Plan
    {
        return $this->subscription($organizationId)?->plan ?? Plan::where('slug', Plan::DEFAULT)->first();
    }

    /** null = o plano não define esse limite. */
    public function limit(string $organizationId, string $name): ?int
    {
        $plan = $this->plan($organizationId);
        $subscription = $this->subscription($organizationId);
        $value = $plan?->limits[$name] ?? null;

        if (! $plan?->per_brand) {
            return $value === null ? null : (int) $value;
        }

        if ($name === 'brands') {
            return $subscription?->brands ?? 1;
        }

        if ($subscription?->status === 'trialing' && isset(config('billing.trial_limits')[$name])) {
            return (int) config('billing.trial_limits')[$name];
        }

        if ($value === null) {
            return null;
        }

        return in_array($name, self::PER_BRAND, true) ? (int) $value * ($subscription?->brands ?? 1) : (int) $value;
    }

    /** Recurso ligado no plano. Plano sem definição libera. */
    public function feature(string $organizationId, string $name, mixed $default = true): mixed
    {
        return $this->plan($organizationId)?->features[$name] ?? $default;
    }

    /** Publicação passa a contar quando é agendada ou publicada pela primeira vez. */
    public function consumePost(Post $post): void
    {
        if (Post::whereKey($post->id)->whereNotNull('billed_at')->exists()) {
            return;
        }

        $this->assertCanCreate($post->organization_id, 'posts_per_month');
        Post::whereKey($post->id)->update(['billed_at' => now()]);
    }

    public function assertActive(string $organizationId): void
    {
        if ($this->subscription($organizationId)?->blocked()) {
            throw new ApiException('subscription_inactive', 'A assinatura está inativa. Regularize para continuar.', 402);
        }
    }

    public function assertCanCreate(string $organizationId, string $name): void
    {
        $this->assertActive($organizationId);
        $limit = $this->limit($organizationId, $name);

        if ($limit !== null && $this->used($organizationId, $name) >= $limit) {
            throw new ApiException('plan_limit_reached', 'O limite do seu plano foi atingido.', 422);
        }
    }

    public function used(string $organizationId, string $name): int
    {
        return $this->tenant->withoutTenant(function () use ($organizationId, $name): int {
            $of = fn (string $model) => $model::query()->where('organization_id', $organizationId);

            return match ($name) {
                'workspaces' => $of(Workspace::class)->count(),
                'brands' => $of(Brand::class)->count(),
                'social_accounts' => $of(SocialAccount::class)->where('status', '!=', SocialAccount::DISCONNECTED)->count(),
                // Convites pendentes ocupam vaga.
                'members' => $of(OrganizationMember::class)->count()
                    + $of(Invitation::class)->whereNull('accepted_at')->where('expires_at', '>', now())->count(),
                'posts_per_month' => $of(Post::class)->where('billed_at', '>=', $this->periodStart($organizationId))->count(),
                'storage_mb' => (int) ceil($of(MediaAsset::class)->sum('size') / 1048576),
                'api_keys' => $of(ApiKey::class)->whereNull('revoked_at')->count(),
                default => 0,
            };
        });
    }

    /** No teste vale o período inteiro, para a virada do mês não zerar a contagem. */
    private function periodStart(string $organizationId): \DateTimeInterface
    {
        $subscription = $this->subscription($organizationId);

        return $subscription?->status === 'trialing' && $subscription->trial_ends_at
            ? $subscription->trial_ends_at->copy()->subDays((int) config('billing.trial_days'))
            : now()->startOfMonth();
    }
}
