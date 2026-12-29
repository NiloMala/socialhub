<?php

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\OrganizationMember;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Regras de papel e acesso a workspaces, usadas por convites e equipe. */
class MemberAccess
{
    public static function rules(string $organizationId): array
    {
        return [
            'role' => ['string', Rule::in(array_column(self::humanRoles(), 'value'))],
            'all_workspaces' => ['sometimes', 'boolean'],
            'workspace_ids' => ['sometimes', 'array', 'list', 'max:200'],
            'workspace_ids.*' => [
                'string', 'distinct',
                Rule::exists('workspaces', 'id')->where('organization_id', $organizationId),
            ],
        ];
    }

    /** @return list<Role> */
    public static function humanRoles(): array
    {
        return array_values(array_filter(Role::cases(), fn (Role $r) => $r !== Role::AiAgent));
    }

    public static function assertCanTouchOwner(OrganizationMember $actor, Role ...$roles): void
    {
        abort_if(in_array(Role::Owner, $roles, true) && $actor->role !== Role::Owner, 403);
    }

    /** @return array{0: bool, 1: list<string>} [todos os workspaces, ids liberados] */
    public static function resolve(Role $role, bool $all, array $ids): array
    {
        if ($role === Role::Owner || $role === Role::Admin) {
            return [true, []];
        }

        if ($role === Role::Creator) {
            return [false, []];
        }

        if ($role !== Role::Client && $all) {
            return [true, []];
        }

        if ($ids === []) {
            throw ValidationException::withMessages(['workspace_ids' => ['Selecione ao menos um workspace.']]);
        }

        return [false, array_values($ids)];
    }
}
