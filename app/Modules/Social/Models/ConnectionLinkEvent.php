<?php

namespace App\Modules\Social\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ConnectionLinkEvent extends Model
{
    use BelongsToOrganization, HasUlids;

    public const UPDATED_AT = null;

    public const OPENED = 'opened';

    public const CONNECTED = 'connected';

    public const RECONNECTED = 'reconnected';

    protected $fillable = ['connection_link_id', 'type', 'provider', 'username'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
