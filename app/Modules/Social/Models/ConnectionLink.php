<?php

namespace App\Modules\Social\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConnectionLink extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = [
        'workspace_id', 'brand_id', 'created_by', 'token_hash', 'providers', 'single_use',
        'expires_at', 'opened_at', 'used_at', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'providers' => 'array', 'single_use' => 'boolean', 'expires_at' => 'datetime',
            'opened_at' => 'datetime', 'used_at' => 'datetime', 'revoked_at' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(ConnectionLinkEvent::class)->orderBy('created_at')->orderBy('id');
    }
}
