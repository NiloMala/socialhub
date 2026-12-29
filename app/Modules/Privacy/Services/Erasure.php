<?php

namespace App\Modules\Privacy\Services;

use App\Models\User;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Social\Services\AccountConnection;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Erasure
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly AccountConnection $connection,
    ) {}

    public function deleteUser(User $user): void
    {
        $orphaned = $user->memberships()->where('role', Role::Owner)->with('organization')->get()
            ->filter(fn (OrganizationMember $m) => ! OrganizationMember::where('organization_id', $m->organization_id)
                ->where('role', Role::Owner)->where('user_id', '!=', $user->id)->exists());

        if ($orphaned->isNotEmpty()) {
            $names = $orphaned->map(fn ($m) => $m->organization->name)->implode(', ');
            throw new ApiException('sole_owner', "Transfira a propriedade ou exclua antes: {$names}.", 409);
        }

        DB::transaction(function () use ($user) {
            Audit::record('account.deleted', $user->id);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('organization_invitations')->where('email', $user->email)->delete();
            // Os registros de auditoria ficam só com o identificador, sem IP nem navegador.
            DB::table('audit_logs')->where('user_id', $user->id)->update(['ip_address' => null, 'user_agent' => null]);
            $user->delete();
        });
    }

    public function deleteOrganization(Organization $organization, string $userId): void
    {
        // Revoga os tokens nas redes antes de apagar as credenciais.
        foreach (SocialAccount::query()->where('status', '!=', SocialAccount::DISCONNECTED)->get() as $account) {
            $this->connection->disconnect($account);
        }

        $this->tenant->withoutTenant(function () use ($organization, $userId) {
            DB::transaction(function () use ($organization, $userId) {
                Audit::record('organization.deleted', $userId, $organization->id);
                $organization->delete(); // as chaves estrangeiras apagam o restante
            });
        });

        Storage::disk(config('socialhub.media.disk'))->deleteDirectory('media/'.$organization->id);
    }
}
