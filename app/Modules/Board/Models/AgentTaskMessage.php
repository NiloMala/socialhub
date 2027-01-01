<?php

namespace App\Modules\Board\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AgentTaskMessage extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['user_id', 'agent_name', 'body'];
}
