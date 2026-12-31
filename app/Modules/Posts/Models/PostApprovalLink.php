<?php

namespace App\Modules\Posts\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostApprovalLink extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = [
        'organization_id', 'post_id', 'created_by', 'token_hash', 'content_hash', 'publish_at', 'expires_at',
        'revoked_at', 'decided_at', 'decision', 'approver_name', 'comment',
    ];

    protected $attributes = [
        'publish_at' => null, 'revoked_at' => null, 'decided_at' => null, 'decision' => null,
        'approver_name' => null, 'comment' => null,
    ];

    protected function casts(): array
    {
        return [
            'publish_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'decided_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
