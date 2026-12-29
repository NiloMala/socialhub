<?php

namespace App\Modules\Developers\Models;

use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ApiKey extends Model
{
    use BelongsToOrganization, HasUlids;

    public const PREFIX = 'shk_';

    /** O que uma chave pode receber. Equipe, cobrança e chaves ficam só no painel. */
    public const SCOPES = [
        Permission::WorkspacesView, Permission::BrandsView, Permission::BrandsManage,
        Permission::AccountsView, Permission::MediaView, Permission::MediaManage,
        Permission::PostsView, Permission::PostsCreate, Permission::PostsApprove,
        Permission::PostsPublish, Permission::CampaignsView, Permission::CampaignsManage, Permission::AnalyticsView,
    ];

    protected $fillable = [
        'created_by', 'name', 'prefix', 'token_hash', 'scopes', 'last_used_at', 'expires_at', 'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function allows(Permission $permission): bool
    {
        return in_array($permission->value, $this->scopes, true);
    }
}
