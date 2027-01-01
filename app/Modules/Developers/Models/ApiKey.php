<?php

namespace App\Modules\Developers\Models;

use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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
        'created_by', 'name', 'prefix', 'token_hash', 'scopes', 'last_used_at', 'expires_at', 'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    /** @return list<string> Vazio e sem "todos" quer dizer nenhum acesso. */
    public function workspaceIds(): array
    {
        return DB::table('api_key_workspace')->where('api_key_id', $this->id)->pluck('workspace_id')->all();
    }

    public function allowsWorkspace(string $workspaceId): bool
    {
        return $this->all_workspaces
            || DB::table('api_key_workspace')->where('api_key_id', $this->id)->where('workspace_id', $workspaceId)->exists();
    }

    /** @param list<string> $ids */
    public function setWorkspaces(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            // A coluna antiga acompanha o primeiro da lista, para a migração poder ser desfeita.
            $this->forceFill(['all_workspaces' => false, 'workspace_id' => $ids[0] ?? null])->save();
            DB::table('api_key_workspace')->where('api_key_id', $this->id)->delete();
            DB::table('api_key_workspace')->insert(array_map(
                fn (string $id) => ['api_key_id' => $this->id, 'workspace_id' => $id],
                array_values(array_unique($ids)),
            ));
        });
    }

    protected function casts(): array
    {
        return ['all_workspaces' => 'boolean', 'scopes' => 'array', 'last_used_at' => 'datetime', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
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
