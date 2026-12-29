<?php

namespace App\Modules\Insights\Http\Controllers;

use App\Modules\Insights\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AppNotification */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'link' => $this->link,
            'workspace_id' => $this->workspace_id,
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
