<?php

namespace App\Modules\Social\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SocialAccount extends Model
{
    use BelongsToOrganization, HasUlids;

    public const CONNECTED = 'connected';

    public const EXPIRED = 'expired';

    public const DISCONNECTED = 'disconnected';

    protected $fillable = [
        'workspace_id', 'brand_id', 'responsible_user_id', 'provider', 'external_id', 'username',
        'display_name', 'avatar_url', 'auth_method', 'status', 'connected_at', 'last_verified_at', 'board_id',
    ];

    protected function casts(): array
    {
        return ['connected_at' => 'datetime', 'last_verified_at' => 'datetime'];
    }

    public function credential(): HasOne
    {
        return $this->hasOne(SocialAccountCredential::class);
    }
}
