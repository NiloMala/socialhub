<?php

namespace App\Modules\Tenancy\Models;

use App\Models\User;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Enums\Role;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OrganizationMember extends Model
{
    use HasUlids;

    protected $fillable = ['organization_id', 'user_id', 'role', 'all_workspaces'];

    protected $attributes = ['all_workspaces' => true];

    protected function casts(): array
    {
        return ['role' => Role::class, 'all_workspaces' => 'boolean'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Só vale quando all_workspaces é falso. */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'member_workspace', 'member_id', 'workspace_id');
    }

    public function canAccessWorkspace(string $workspaceId): bool
    {
        return $this->all_workspaces || $this->workspaces()->whereKey($workspaceId)->exists();
    }

    public function can(Permission $permission): bool
    {
        return $this->role->can($permission);
    }
}
