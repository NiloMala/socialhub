<?php

namespace App\Modules\Media\Http\Resources;

use App\Modules\Media\Models\MediaAsset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/** @mixin MediaAsset */
class MediaAssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $url = fn (string $variant) => URL::temporarySignedRoute(
            'media.file', now()->addMinutes(30), ['id' => $this->id, 'variant' => $variant], absolute: false,
        );

        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'mime' => $this->mime,
            'size' => $this->size,
            'width' => $this->width,
            'height' => $this->height,
            'alt_text' => $this->alt_text,
            'tags' => $this->tags,
            'is_favorite' => $this->is_favorite,
            'folder_id' => $this->folder_id,
            'brand_id' => $this->brand_id,
            'duplicate_of' => $this->duplicate_of,
            'url' => $url('original'),
            'thumbnail_url' => $this->thumbnail_path ? $url('thumbnail') : null,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
