<?php

namespace App\Modules\Insights\Services;

use App\Modules\Insights\Models\AppNotification;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\TenantContext;

/** Avisos internos. Requer o TenantContext da organização. */
class Notifier
{
    public function __construct(private readonly TenantContext $tenant) {}

    /**
     * Avisa quem tem a permissão e acesso ao workspace, mais os usuários indicados.
     *
     * @param  list<?string>  $alsoUserIds
     * @return list<string> usuários avisados
     */
    public function send(Permission $permission, string $workspaceId, string $type, string $title, ?string $body = null, ?string $link = null, array $alsoUserIds = [], ?string $except = null): array
    {
        $members = OrganizationMember::where('organization_id', $this->tenant->organization()->id)->get();

        $sent = [];

        foreach ($members as $member) {
            $wanted = $member->can($permission) || in_array($member->user_id, $alsoUserIds, true);

            if (! $wanted || $member->user_id === $except || ! $member->canAccessWorkspace($workspaceId)) {
                continue;
            }

            AppNotification::create([
                'user_id' => $member->user_id, 'workspace_id' => $workspaceId, 'type' => $type,
                'title' => $title, 'body' => $body === null ? null : mb_substr($body, 0, 500), 'link' => $link,
            ]);
            $sent[] = $member->user_id;
        }

        return $sent;
    }
}
