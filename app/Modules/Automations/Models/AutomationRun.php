<?php

namespace App\Modules\Automations\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AutomationRun extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['organization_id', 'automation_id', 'status', 'result', 'error', 'finished_at'];

    protected function casts(): array
    {
        return ['result' => 'array', 'finished_at' => 'datetime'];
    }
}
