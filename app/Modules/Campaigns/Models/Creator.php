<?php

namespace App\Modules\Campaigns\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Creator extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['workspace_id', 'name', 'email', 'phone', 'location', 'niches', 'handles', 'audience_size', 'status', 'commission_type', 'commission_value', 'notes'];

    protected function casts(): array
    {
        return ['niches' => 'array', 'handles' => 'array', 'audience_size' => 'integer', 'commission_value' => 'integer'];
    }
}
