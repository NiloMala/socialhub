<?php

namespace App\Modules\Insights\Http\Controllers;

use App\Modules\Board\Models\AgentTask;
use App\Modules\Posts\Models\Post;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "O que precisa de mim?": o estado atual, para a pessoa ou para o assistente dela.
 * Diferente das notificações, não depende de alguém ter marcado como lida.
 */
class AttentionController
{
    private const LIMIT = 10;

    /** Falhas mais antigas que isso já não pedem ação. */
    private const FAILURE_DAYS = 14;

    public function __invoke(Request $request, TenantContext $tenant): JsonResponse
    {
        $workspace = $tenant->workspace()->id;
        $posts = fn () => Post::where('workspace_id', $workspace)->with('targets.account');

        return new JsonResponse(['data' => [
            'failed' => $this->section(
                $posts()->whereIn('status', ['failed', 'partially_published'])
                    ->where('updated_at', '>=', now()->subDays(self::FAILURE_DAYS))->orderByDesc('updated_at')
            ),
            'awaiting_approval' => $this->section($posts()->where('status', 'pending_approval')->orderBy('updated_at')),
            'drafts' => $this->section($posts()->where('status', 'draft')->orderByDesc('updated_at')),
            'next_72h' => $this->section(
                $posts()->where('status', 'scheduled')->where('scheduled_at', '<=', now()->addHours(72))->orderBy('scheduled_at')
            ),
            'open_tasks' => $this->tasks($request, $workspace),
            // null: esta chave ou função não pode ver as contas.
            'expired_accounts' => $this->canSeeAccounts($request, $tenant)
                ? SocialAccount::where('workspace_id', $workspace)->where('status', 'expired')->get()
                    ->map(fn (SocialAccount $a) => [
                        'account_id' => $a->id, 'provider' => $a->provider, 'username' => $a->username,
                        'url' => $this->url("contas/{$a->id}"),
                    ])->values()->all()
                : null,
        ]]);
    }

    private function section($query): array
    {
        return [
            'total' => (clone $query)->count(),
            'items' => $query->limit(self::LIMIT)->get()->map(fn (Post $post) => [
                'post_id' => $post->id,
                'title' => $post->title ?: Str::limit((string) $post->text, 80),
                'status' => $post->status,
                'agent_name' => $post->agent_name,
                'scheduled_at' => $post->scheduled_at?->toIso8601ZuluString(),
                'errors' => $post->targets->where('status', 'failed')->map(fn ($t) => [
                    'provider' => $t->account->provider, 'message' => $t->error_message,
                ])->values()->all(),
                'url' => $this->url("publicacoes/{$post->id}"),
            ])->all(),
        ];
    }

    /** Um assistente só recebe os recados dele; a pessoa vê todos. */
    private function tasks(Request $request, string $workspace): array
    {
        $query = AgentTask::where('workspace_id', $workspace)->where('status', 'open')
            ->visibleTo($request->attributes->get('api_key')?->agentName());

        return [
            'total' => (clone $query)->count(),
            'items' => $query->orderBy('created_at')->limit(self::LIMIT)->get()->map(fn (AgentTask $task) => [
                'task_id' => $task->id,
                'title' => $task->title,
                'assignee' => $task->assignee,
                'due_at' => $task->due_at?->toIso8601ZuluString(),
                'url' => $this->url('mural'),
            ])->all(),
        ];
    }

    private function canSeeAccounts(Request $request, TenantContext $tenant): bool
    {
        $key = $request->attributes->get('api_key');

        return $tenant->membership()->can(Permission::AccountsView) && (! $key || $key->allows(Permission::AccountsView));
    }

    private function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$path;
    }
}
