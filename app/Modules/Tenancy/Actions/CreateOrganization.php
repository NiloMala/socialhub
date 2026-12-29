<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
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

            Audit::record('organization.created', $owner->id, $organization->id, $organization);

            return $member;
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
