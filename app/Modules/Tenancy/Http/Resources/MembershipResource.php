<?php

namespace App\Modules\Tenancy\Http\Resources;

use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrganizationMember */
class MembershipResource extends JsonResource
{
    /** Carrega o necessário sem consulta por organização. */
    public static function load(Collection $members): Collection
    {
        return app(TenantContext::class)->withoutTenant(fn () => $members->load([
            'organization.workspaces' => fn ($query) => $query->orderBy('name'),
            'workspaces' => fn ($query) => $query->orderBy('name'),
        ]));
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->organization->id,
            'name' => $this->organization->name,
            'slug' => $this->organization->slug,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'permissions' => array_map(fn (Permission $p) => $p->value, $this->role->permissions()),
            'all_workspaces' => $this->all_workspaces,
            'workspaces' => $this->role->can(Permission::WorkspacesView)
                ? ($this->all_workspaces ? $this->organization->workspaces : $this->resource->workspaces)->map(fn (Workspace $w) => [
                    'id' => $w->id, 'name' => $w->name, 'slug' => $w->slug,
                ])->values()->all()
                : [],
        ];
    }
}
