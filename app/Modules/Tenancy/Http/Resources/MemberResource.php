<?php

namespace App\Modules\Tenancy\Http\Resources;

use App\Modules\Tenancy\Models\OrganizationMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrganizationMember */
class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email],
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'all_workspaces' => $this->all_workspaces,
            'workspace_ids' => $this->all_workspaces ? [] : $this->resource->workspaces->pluck('id')->values()->all(),
            'is_you' => $this->user_id === $request->user()->id,
            'joined_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
