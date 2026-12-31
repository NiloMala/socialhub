<?php

namespace App\Modules\Social\Http\Resources;

use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Services\ProviderRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SocialAccount */
class SocialAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'brand_id' => $this->brand_id,
            'provider' => $this->provider,
            'external_id' => $this->external_id,
            'username' => $this->username,
            'display_name' => $this->display_name,
            'avatar_url' => $this->avatar_url,
            'profile_url' => app(ProviderRegistry::class)->get($this->provider)->profileUrl($this->username),
            'auth_method' => $this->auth_method,
            'board_id' => $this->board_id,
            'status' => $this->status,
            'responsible_user_id' => $this->responsible_user_id,
            'connected_at' => $this->connected_at->toIso8601ZuluString(),
            'last_verified_at' => $this->last_verified_at?->toIso8601ZuluString(),
        ];
    }
}
