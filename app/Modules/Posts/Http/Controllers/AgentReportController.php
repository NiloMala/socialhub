<?php

namespace App\Modules\Posts\Http\Controllers;

use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostEvent;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** O que os agentes prepararam no mês e o que foi aproveitado. */
class AgentReportController
{
    private const GROUPS = [
        'published' => ['published', 'partially_published'],
        'approved' => ['approved', 'scheduled', 'queued', 'processing'],
        'waiting' => ['draft', 'pending_approval'],
        'discarded' => ['cancelled', 'failed'],
    ];

    public function __construct(private readonly TenantContext $tenant) {}

    public function show(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['sometimes', 'date_format:Y-m']]);
        $timezone = $this->tenant->organization()->timezone ?: 'America/Sao_Paulo';
        $month = $data['month'] ?? now($timezone)->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month, $timezone);

        $posts = Post::where('workspace_id', $this->tenant->workspace()->id)->whereNotNull('agent_name')
            ->where('created_at', '>=', $start->copy()->utc())
            ->where('created_at', '<', $start->copy()->addMonth()->utc())
            ->get(['id', 'agent_name', 'status']);
        $returned = PostEvent::whereIn('post_id', $posts->pluck('id'))->where('type', 'rejected')->pluck('post_id')->flip();

        $agents = $posts->groupBy('agent_name')->map(fn ($group, $name) => [
            'name' => $name,
            'created' => $group->count(),
            ...collect(self::GROUPS)->map(fn ($statuses) => $group->whereIn('status', $statuses)->count())->all(),
            'returned' => $group->filter(fn ($post) => $returned->has($post->id))->count(),
        ])->sortByDesc('created')->values();

        return new JsonResponse(['data' => ['month' => $month, 'agents' => $agents]]);
    }
}
