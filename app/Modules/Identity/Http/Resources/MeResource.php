<?php

namespace App\Modules\Identity\Http\Resources;

use App\Models\User;
use App\Modules\Tenancy\Http\Resources\MembershipResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class MeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $members = MembershipResource::load($this->memberships()->get())
            ->sortBy(fn ($member) => mb_strtolower($member->organization->name))
            ->values();

        return [
            'user' => new UserResource($this->resource),
            'organizations' => MembershipResource::collection($members),
        ];
    }
}
