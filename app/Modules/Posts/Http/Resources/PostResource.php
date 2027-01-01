<?php

namespace App\Modules\Posts\Http\Resources;

use App\Modules\Media\Http\Resources\MediaAssetResource;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostTarget;
use App\Modules\Posts\Services\PostLinks;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $date = fn ($value) => $value?->toIso8601ZuluString();
        $this->resource->targets->loadMissing('trackingLink');
        $links = app(PostLinks::class);

        return [
            'id' => $this->id,
            'brand_id' => $this->brand_id,
            'title' => $this->title,
            'format' => $this->format,
            'text' => $this->text,
            'link' => $this->link,
            'utm' => $this->utm ?: null,
            'whatsapp' => $this->whatsapp_message ? ['message' => $this->whatsapp_message] : null,
            'status' => $this->status,
            'scheduled_at' => $date($this->scheduled_at),
            'published_at' => $date($this->published_at),
            'created_by' => $this->created_by,
            'agent_name' => $this->agent_name,
            'created_at' => $date($this->created_at),
            'updated_at' => $date($this->updated_at),
            'media' => $this->resource->media->map(fn ($m) => (new MediaAssetResource($m))->resolve($request))->values()->all(),
            'targets' => $this->resource->targets->map(fn (PostTarget $t) => [
                'id' => $t->id,
                'account_id' => $t->social_account_id,
                'account' => [
                    'provider' => $t->account->provider,
                    'username' => $t->account->username,
                    'display_name' => $t->account->display_name,
                    'avatar_url' => $t->account->avatar_url,
                ],
                'text' => $t->text,
                'status' => $t->status,
                'external_url' => $t->external_url,
                // Só depois de enviado: antes disso o link não está em lugar nenhum.
                'tracking' => $t->status === 'published' && $t->trackingLink
                    ? ['url' => $links->url($t), 'clicks' => $t->trackingLink->clicks] : null,
                'error_code' => $t->error_code,
                'error_message' => $t->error_message,
                'attempts' => $t->attempts,
                'published_at' => $date($t->published_at),
            ])->values()->all(),
        ];
    }
}
