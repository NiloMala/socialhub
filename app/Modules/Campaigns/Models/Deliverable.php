<?php

namespace App\Modules\Campaigns\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Deliverable extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $table = 'creator_deliverables';

    protected $fillable = ['workspace_id', 'campaign_id', 'creator_id', 'title', 'due_on', 'status', 'url'];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }
}
