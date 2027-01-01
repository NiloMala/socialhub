<?php

namespace App\Modules\Ai\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class OrganizationAiKey extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['created_by', 'provider', 'api_key', 'hint'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted'];
    }
}
