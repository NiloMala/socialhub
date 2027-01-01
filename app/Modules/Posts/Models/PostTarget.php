<?php

namespace App\Modules\Posts\Models;

use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PostTarget extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = [
        'organization_id', 'post_id', 'social_account_id', 'text', 'status', 'record_key', 'external_id',
        'external_url', 'error_code', 'error_message', 'attempts', 'next_attempt_at', 'published_at',
    ];

    protected $attributes = [
        'status' => 'draft', 'attempts' => 0, 'record_key' => null, 'external_id' => null, 'external_url' => null,
        'error_code' => null, 'error_message' => null, 'next_attempt_at' => null, 'published_at' => null, 'text' => null,
    ];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'next_attempt_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function trackingLink(): HasOne
    {
        return $this->hasOne(TrackingLink::class, 'post_target_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }
}
