<?php

namespace App\Modules\Media\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = [
        'workspace_id', 'brand_id', 'folder_id', 'uploaded_by', 'disk', 'path', 'thumbnail_path', 'name',
        'kind', 'mime', 'size', 'width', 'height', 'sha256', 'duplicate_of', 'alt_text', 'tags', 'is_favorite',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array', 'is_favorite' => 'boolean',
            'size' => 'integer', 'width' => 'integer', 'height' => 'integer',
        ];
    }
}
