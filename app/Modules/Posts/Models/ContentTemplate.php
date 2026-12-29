<?php

namespace App\Modules\Posts\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ContentTemplate extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['workspace_id', 'name', 'text'];
}
