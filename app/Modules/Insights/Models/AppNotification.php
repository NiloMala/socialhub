<?php

namespace App\Modules\Insights\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    use BelongsToOrganization, HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'app_notifications';

    protected $fillable = ['user_id', 'workspace_id', 'type', 'title', 'body', 'link', 'read_at'];

    protected $attributes = ['read_at' => null, 'body' => null, 'link' => null];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
