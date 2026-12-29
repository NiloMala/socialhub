<?php

namespace App\Modules\Tenancy\Models;

use App\Modules\Tenancy\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sem BelongsToOrganization porque o aceite acontece sem organização ativa.
 * Nas rotas de organização, filtre por organization_id.
 */
class Invitation extends Model
{
    use HasUlids;

    public const DAYS = 7;

    protected $table = 'organization_invitations';

    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'all_workspaces' => 'boolean',
            'workspace_ids' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at');
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
