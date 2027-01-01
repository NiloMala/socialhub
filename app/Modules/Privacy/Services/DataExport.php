<?php

namespace App\Modules\Privacy\Services;

use App\Models\User;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\AuditLog;
use Illuminate\Support\Facades\DB;

/** Dados pessoais do próprio usuário. Conteúdo da organização pertence a ela. */
class DataExport
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function for(User $user): array
    {
        return $this->tenant->withoutTenant(fn () => [
            'generated_at' => now()->toIso8601ZuluString(),
            'account' => $user->only([
                'id', 'name', 'email', 'locale', 'timezone', 'email_verified_at',
                'terms_accepted_at', 'terms_version', 'last_login_at', 'created_at',
            ]),
            'organizations' => $user->memberships()->with('organization')->get()->map(fn ($m) => [
                'name' => $m->organization->name, 'role' => $m->role->value, 'since' => $m->created_at,
            ]),
            'sessions' => DB::table('sessions')->where('user_id', $user->id)->get(['ip_address', 'user_agent', 'last_activity']),
            'activity' => AuditLog::where('user_id', $user->id)->orderByDesc('id')->limit(5000)
                ->get(['action', 'organization_id', 'ip_address', 'user_agent', 'created_at']),
            'ai_requests' => DB::table('ai_generations')->where('user_id', $user->id)
                ->orderByDesc('created_at')->limit(1000)->get(['kind', 'input', 'created_at']),
            'agent_tasks' => DB::table('agent_tasks')->where('created_by', $user->id)->orderByDesc('created_at')->limit(1000)
                ->get(['title', 'instructions', 'created_by_agent', 'created_at']),
            'agent_task_replies' => DB::table('agent_task_messages')->where('user_id', $user->id)->orderByDesc('created_at')->limit(1000)
                ->get(['agent_name', 'body', 'created_at']),
            'notifications' => DB::table('app_notifications')->where('user_id', $user->id)->limit(1000)->get(),
        ]);
    }
}
