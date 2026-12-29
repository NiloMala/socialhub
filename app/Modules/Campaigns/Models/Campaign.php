<?php

namespace App\Modules\Campaigns\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['workspace_id', 'brand_id', 'name', 'type', 'objective', 'product', 'target_audience', 'budget_cents', 'revenue_goal_cents', 'starts_on', 'ends_on', 'status'];

    protected function casts(): array
    {
        return ['budget_cents' => 'integer', 'revenue_goal_cents' => 'integer', 'starts_on' => 'date', 'ends_on' => 'date'];
    }
}
