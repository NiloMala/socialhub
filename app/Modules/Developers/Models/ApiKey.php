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
        Permission::PostsSchedule, Permission::PostsPublish, Permission::CampaignsView, Permission::CampaignsManage, Permission::AnalyticsView,
    ];

    protected $fillable = [
        'created_by', 'workspace_id', 'name', 'prefix', 'token_hash', 'scopes', 'last_used_at', 'expires_at', 'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function allows(Permission $permission): bool
    {
        // Quem pode publicar também pode agendar, inclusive as chaves criadas antes de o agendamento ser separado.
        return in_array($permission->value, $this->scopes, true)
            || ($permission === Permission::PostsSchedule && in_array(Permission::PostsPublish->value, $this->scopes, true));
    }

    /** Nome para mostrar como autor. O app do Gemini se cadastra como "Google". */
    public function agentName(): string
    {
        $name = trim((string) preg_replace('/\s*\(login\)$/u', '', (string) $this->name));

        if ($this->oauth_client_id && str_starts_with($name, 'Google')) {
            return 'Gemini';
        }

        return mb_substr($name !== '' ? $name : 'Agente', 0, 80);
    }
}
