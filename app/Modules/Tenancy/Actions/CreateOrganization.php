<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrganization
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(User $owner, string $name, ?string $timezone = null): OrganizationMember
    {
        return DB::transaction(function () use ($owner, $name, $timezone) {
            $organization = new Organization([
                'name' => $name,
                'timezone' => $timezone ?? config('socialhub.default_timezone'),
            ]);
            $organization->slug = $this->uniqueSlug($name);
            $organization->save();

            $member = $organization->members()->create([
                'user_id' => $owner->id,
                'role' => Role::Owner,
            ]);

            $this->tenant->withoutTenant(
                fn () => $organization->workspaces()->create(['name' => 'Principal', 'slug' => 'principal']),
            );

            $this->startTrial($owner, $organization);

            Audit::record('organization.created', $owner->id, $organization->id, $organization);

            return $member;
        });
    }

    /** Um teste por pessoa: criar outra organização não renova o período. */
    private function startTrial(User $owner, Organization $organization): void
    {
        if (! config('billing.enabled')) {
            return;
        }

        $this->tenant->withoutTenant(function () use ($owner, $organization) {
            $owned = OrganizationMember::where('user_id', $owner->id)->where('role', Role::Owner)->pluck('organization_id');
            $plan = Plan::where('slug', config('billing.trial_plan'))->first();

            if ($plan && ! Subscription::whereIn('organization_id', $owned)->exists()) {
                Subscription::create([
                    'organization_id' => $organization->id, 'plan_id' => $plan->id, 'status' => 'trialing',
                    'trial_ends_at' => now()->addDays((int) config('billing.trial_days')),
                ]);
            }
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'organizacao', 100, '');

        return Organization::where('slug', $base)->exists()
            ? $base.'-'.Str::lower(Str::random(8))
            : $base;
    }
}
