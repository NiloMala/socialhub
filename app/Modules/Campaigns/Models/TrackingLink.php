<?php

namespace App\Modules\Campaigns\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TrackingLink extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['workspace_id', 'campaign_id', 'creator_id', 'code', 'target_url', 'coupon', 'clicks'];

    protected function casts(): array
    {
        return ['clicks' => 'integer'];
    }
}
