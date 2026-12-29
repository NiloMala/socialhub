<?php

namespace App\Modules\Ai\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiGenerationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand_id' => $this->brand_id,
            'kind' => $this->kind,
            'input' => $this->input,
            'variants' => $this->output['variants'] ?? [],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
