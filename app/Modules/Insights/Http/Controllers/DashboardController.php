<?php

namespace App\Modules\Insights\Http\Controllers;

use App\Modules\Analytics\Services\Report;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Posts\Models\Post;
use App\Modules\Posts\Models\PostEvent;
use App\Modules\Posts\Models\PostTarget;
use App\Modules\Social\Models\SocialAccount;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Só números que o sistema realmente tem. Métricas das redes vêm como null. */
class DashboardController
{
    public function __invoke(Request $request, TenantContext $tenant): JsonResponse
    {
        $f = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
            'brand_id' => ['sometimes', 'string'],
            'provider' => ['sometimes', 'string'],
        ]);
        $to = isset($f['to']) ? Carbon::parse($f['to'])->utc() : now();
        $from = isset($f['from']) ? Carbon::parse($f['from'])->utc() : $to->copy()->subDays(30);
        $workspace = $tenant->workspace()->id;

        $accounts = SocialAccount::where('workspace_id', $workspace)->where('status', '!=', 'disconnected')
            ->when($f['brand_id'] ?? null, fn ($q, $v) => $q->where('brand_id', $v))
            ->when($f['provider'] ?? null, fn ($q, $v) => $q->where('provider', $v))
            ->get();

        $posts = fn () => Post::where('workspace_id', $workspace)
            ->when($f['brand_id'] ?? null, fn ($q, $v) => $q->where('brand_id', $v))
            ->when($f['provider'] ?? null, fn ($q, $v) => $q->whereHas('targets.account', fn ($a) => $a->where('provider', $v)));

        $targets = PostTarget::whereHas('post', fn ($q) => $q->where('workspace_id', $workspace)
            ->when($f['brand_id'] ?? null, fn ($b, $v) => $b->where('brand_id', $v)))
            ->whereBetween('updated_at', [$from, $to])
            ->whereIn('status', ['published', 'failed'])
            ->with('account')->get()
            ->when($f['provider'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => $t->account->provider === $v));

        $byProvider = $targets->groupBy(fn ($t) => $t->account->provider)->map(fn ($group, $provider) => [
            'provider' => $provider,
            'published' => $group->where('status', 'published')->count(),
            'failed' => $group->where('status', 'failed')->count(),
        ])->values();

        $upcoming = $posts()->where('status', 'scheduled')->orderBy('scheduled_at')->limit(5)->get()
            ->map(fn (Post $p) => [
                'id' => $p->id, 'title' => $p->title, 'text' => mb_substr($p->text, 0, 140),
                'scheduled_at' => $p->scheduled_at->toIso8601ZuluString(),
            ]);

        $activity = PostEvent::whereIn('post_id', $posts()->select('id'))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(10)->get()
            ->map(fn (PostEvent $e) => [
                'post_id' => $e->post_id, 'type' => $e->type, 'message' => $e->message,
                'created_at' => $e->created_at->toIso8601ZuluString(),
            ]);

        $report = app(Report::class)->build($workspace, $from, $to, $tenant->organization()->timezone, $f['brand_id'] ?? null, $f['provider'] ?? null);
        $growth = $report['accounts']->pluck('followers_growth')->filter(fn ($v) => $v !== null);

        return new JsonResponse(['data' => [
            'period' => ['from' => $from->toIso8601ZuluString(), 'to' => $to->toIso8601ZuluString()],
            'accounts' => [
                'connected' => $accounts->where('status', 'connected')->count(),
                'expired' => $accounts->where('status', 'expired')->count(),
            ],
            'posts' => [
                'published' => $posts()->whereIn('status', ['published', 'partially_published'])->whereBetween('published_at', [$from, $to])->count(),
                'scheduled' => $posts()->where('status', 'scheduled')->count(),
                'pending_approval' => $posts()->where('status', 'pending_approval')->count(),
                'failed' => $posts()->whereIn('status', ['failed', 'partially_published'])->whereBetween('updated_at', [$from, $to])->count(),
                'drafts' => $posts()->where('status', 'draft')->count(),
            ],
            'by_provider' => $byProvider,
            'upcoming' => $upcoming,
            'activity' => $activity,
            'alerts' => $accounts->where('status', 'expired')->values()->map(fn ($a) => [
                'type' => 'account_expired', 'account_id' => $a->id,
                'message' => "A conexão de @{$a->username} expirou.",
            ]),
            'storage_used_bytes' => $tenant->membership()->can(Permission::MediaView) ? (int) MediaAsset::sum('size') : null,
            // null significa indisponível, não zero.
            'metrics' => [
                'reach' => null, 'impressions' => null, 'engagement' => $report['totals']['engagement'],
                'followers_growth' => $growth->isEmpty() ? null : $growth->sum(),
                'clicks' => null, 'conversions' => null, 'revenue' => null,
            ],
        ]]);
    }
}
