<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Http\Resources\MemberResource;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\OrganizationMember;
use App\Modules\Tenancy\Support\MemberAccess;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use App\Support\Http\Pagination;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MemberController
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function roles(): JsonResponse
    {
        $isOwner = $this->tenant->membership()->role === Role::Owner;

        return new JsonResponse(['data' => array_map(fn (Role $role) => [
            'value' => $role->value,
            'label' => $role->label(),
            'permissions' => array_map(fn (Permission $p) => $p->value, $role->permissions()),
            'assignable' => $role !== Role::AiAgent && ($role !== Role::Owner || $isOwner),
        ], Role::cases())]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = OrganizationMember::query()
            ->with(['user', 'workspaces'])
            ->where('organization_id', $this->tenant->organization()->id)
            ->orderBy('created_at')->orderBy('id');

        return Pagination::respond($query, $request, MemberResource::class);
    }

    public function update(Request $request, string $member): MemberResource
    {
        $rules = MemberAccess::rules($this->tenant->organization()->id);
        $rules['role'] = ['sometimes', 'required', ...$rules['role']];
        $data = $request->validate($rules);

        return $this->locked(function () use ($request, $member, $data) {
            $target = $this->find($member);
            $role = isset($data['role']) ? Role::from($data['role']) : $target->role;
            MemberAccess::assertCanTouchOwner($this->tenant->membership(), $target->role, $role);

            if ($role !== Role::Owner) {
                $this->assertNotLastOwner($target);
            }

            [$all, $ids] = MemberAccess::resolve(
                $role,
                (bool) ($data['all_workspaces'] ?? $target->all_workspaces),
                $data['workspace_ids'] ?? $target->workspaces()->pluck('workspaces.id')->all(),
            );

            $target->update(['role' => $role, 'all_workspaces' => $all]);
            $target->workspaces()->sync($ids);
            $this->audit($request, 'member.updated', $target, ['role' => $role->value, 'all_workspaces' => $all]);

            return new MemberResource($target->load(['user', 'workspaces']));
        });
    }

    public function destroy(Request $request, string $member): Response
    {
        $this->locked(function () use ($request, $member) {
            $target = $this->find($member);

            if ($target->id === $this->tenant->membership()->id) {
                throw new ApiException('use_leave', 'Para sair, use "Sair da organização".', 409);
            }

            MemberAccess::assertCanTouchOwner($this->tenant->membership(), $target->role);
            $this->assertNotLastOwner($target);
            $target->delete();
            $this->audit($request, 'member.removed', $target, ['user_id' => $target->user_id]);
        });

        return response()->noContent();
    }

    public function leave(Request $request): Response
    {
        $this->locked(function () use ($request) {
            $self = $this->find($this->tenant->membership()->id);
            $this->assertNotLastOwner($self);
            $self->delete();
            $this->audit($request, 'member.left', $self);
        });

        return response()->noContent();
    }

    /** Trava a organização para alterações simultâneas não removerem todos os donos. */
    private function locked(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback) {
            Organization::whereKey($this->tenant->organization()->id)->lockForUpdate()->first();

            return $callback();
        });
    }

    private function find(string $id): OrganizationMember
    {
        return OrganizationMember::where('organization_id', $this->tenant->organization()->id)->findOrFail($id);
    }

    private function assertNotLastOwner(OrganizationMember $member): void
    {
        $owners = OrganizationMember::where('organization_id', $member->organization_id)->where('role', Role::Owner->value);

        if ($member->role === Role::Owner && $owners->count() === 1) {
            throw new ApiException('last_owner', 'A organização precisa de pelo menos um proprietário.', 409);
        }
    }

    private function audit(Request $request, string $action, OrganizationMember $member, array $metadata = []): void
    {
        Audit::record($action, $request->user()->id, $member->organization_id, $member, $metadata);
    }
}
