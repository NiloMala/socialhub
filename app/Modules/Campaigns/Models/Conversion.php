<?php

namespace App\Modules\Campaigns\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Conversion extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['workspace_id', 'campaign_id', 'creator_id', 'tracking_link_id', 'external_id', 'amount_cents', 'commission_cents', 'occurred_at'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'commission_cents' => 'integer', 'occurred_at' => 'datetime'];
    }
}
