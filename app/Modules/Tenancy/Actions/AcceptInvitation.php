<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Models\Workspace;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;

/** Chame dentro de uma transação, com o convite travado. */
class AcceptInvitation
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Invitation $invitation, User $user): void
    {
        // Receber o token no e-mail comprova a posse do endereço.
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $member = OrganizationMember::firstOrNew([
            'organization_id' => $invitation->organization_id,
            'user_id' => $user->id,
        ]);

        if (! $member->exists) {
            $member->fill(['role' => $invitation->role, 'all_workspaces' => $invitation->all_workspaces])->save();

            $this->tenant->withoutTenant(function () use ($member, $invitation) {
                // Ignora workspaces excluídos depois do convite.
                $member->workspaces()->sync(Workspace::where('organization_id', $invitation->organization_id)
                    ->whereKey($invitation->workspace_ids)->pluck('id'));
            });
        }

        $invitation->update(['accepted_at' => now()]);
        Audit::record('invitation.accepted', $user->id, $invitation->organization_id, $invitation);
    }
}
