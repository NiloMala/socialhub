<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Posts\Models\PostTarget;
use App\Modules\Social\Models\SocialAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Engajamento = curtidas + respostas + reposts + citações. Não há taxa,
 * porque a rede não informa alcance nem impressões.
 */
class Report
{
    private const ENGAGEMENT = ['likes', 'replies', 'reposts', 'quotes'];

    /** Mínimo de publicações para sugerir um horário. */
    private const MIN_POSTS = 5;

    public function build(string $workspaceId, Carbon $from, Carbon $to, string $timezone, ?string $brandId = null, ?string $provider = null): array
    {
        $accounts = SocialAccount::where('workspace_id', $workspaceId)
            ->when($brandId, fn ($q, $v) => $q->where('brand_id', $v))
            ->when($provider, fn ($q, $v) => $q->where('provider', $v))
            ->get();

        $snapshots = DB::table('account_snapshots')->whereIn('social_account_id', $accounts->pluck('id'))
            ->whereBetween('day', [$from->copy()->setTimezone($timezone)->toDateString(), $to->copy()->setTimezone($timezone)->toDateString()])
            ->orderBy('day')->get()->groupBy('social_account_id');

        $accountRows = $accounts->map(function (SocialAccount $a) use ($snapshots) {
            $series = ($snapshots[$a->id] ?? collect())->whereNotNull('followers')->values();

            return [
                'account_id' => $a->id, 'provider' => $a->provider, 'username' => $a->username,
                'followers' => $series->last()?->followers,
                // Precisa de pelo menos dois dias para haver crescimento.
                'followers_growth' => $series->count() > 1 ? $series->last()->followers - $series->first()->followers : null,
                'series' => $series->map(fn ($s) => ['day' => substr($s->day, 0, 10), 'followers' => $s->followers])->all(),
            ];
        })->values();

        $posts = $this->posts($accounts->pluck('id'), $from, $to, $brandId);
        $measured = $posts->whereNotNull('engagement');

        $totals = [];
        foreach ([...self::ENGAGEMENT, 'bookmarks', 'engagement'] as $metric) {
            $values = $measured->pluck($metric)->filter(fn ($v) => $v !== null);
            $totals[$metric] = $values->isEmpty() ? null : $values->sum();
        }

        $hours = $measured->count() < self::MIN_POSTS ? null : $measured
            ->groupBy(fn ($p) => Carbon::parse($p['published_at'])->setTimezone($timezone)->hour)
            ->map(fn ($group, $hour) => ['hour' => $hour, 'posts' => $group->count(), 'average_engagement' => round($group->avg('engagement'), 2)])
            ->sortByDesc('average_engagement')->take(5)->values();

        return [
            'period' => ['from' => $from->toIso8601ZuluString(), 'to' => $to->toIso8601ZuluString()],
            'accounts' => $accountRows,
            'totals' => $totals,
            'posts_published' => $posts->count(),
            'posts_measured' => $measured->count(),
            'top_posts' => $measured->sortByDesc('engagement')->take(10)->values(),
            'best_hours' => $hours,
            'link_clicks' => $this->linkClicks($accounts->pluck('id'), $from, $to, $brandId),
            'unavailable' => ['reach', 'impressions', 'views', 'clicks'],
        ];
    }

    /** Cliques nos links do SocialHub, contados aqui; "clicks" em unavailable são os das redes. */
    private function linkClicks(Collection $accountIds, Carbon $from, Carbon $to, ?string $brandId): array
    {
        $targets = PostTarget::with(['post', 'account', 'trackingLink'])->whereHas('trackingLink')
            ->whereIn('social_account_id', $accountIds)->where('status', 'published')
            ->whereBetween('published_at', [$from, $to])
            ->when($brandId, fn ($q, $v) => $q->whereHas('post', fn ($p) => $p->where('brand_id', $v)))
            ->orderByDesc('published_at')->limit(2000)->get();

        return [
            'total' => (int) $targets->sum(fn (PostTarget $t) => $t->trackingLink->clicks),
            'posts' => $targets->sortByDesc(fn (PostTarget $t) => $t->trackingLink->clicks)->take(100)->map(fn (PostTarget $t) => [
                'post_id' => $t->post_id, 'target_id' => $t->id,
                'provider' => $t->account->provider, 'username' => $t->account->username,
                'text' => mb_substr($t->text ?? $t->post->text, 0, 140),
                'published_at' => $t->published_at->toIso8601ZuluString(),
                'clicks' => $t->trackingLink->clicks,
            ])->values()->all(),
        ];
    }

    /** @return Collection<int, array> uma linha por destino publicado, com a última coleta */
    public function posts(Collection $accountIds, Carbon $from, Carbon $to, ?string $brandId = null): Collection
    {
        $targets = PostTarget::with(['post', 'account'])
            ->whereIn('social_account_id', $accountIds)->where('status', 'published')
            ->whereBetween('published_at', [$from, $to])
            ->when($brandId, fn ($q, $v) => $q->whereHas('post', fn ($p) => $p->where('brand_id', $v)))
            ->orderByDesc('published_at')->limit(2000)->get();

        $latest = DB::table('post_snapshots')->whereIn('post_target_id', $targets->pluck('id'))
            ->orderBy('day')->get()->keyBy('post_target_id'); // o último dia prevalece

        return $targets->map(function (PostTarget $t) use ($latest) {
            $row = $latest[$t->id] ?? null;
            $metrics = [];
            foreach ([...self::ENGAGEMENT, 'bookmarks'] as $metric) {
                $metrics[$metric] = $row?->{$metric};
            }
            $known = array_filter(array_intersect_key($metrics, array_flip(self::ENGAGEMENT)), fn ($v) => $v !== null);

            return [
                'post_id' => $t->post_id, 'target_id' => $t->id,
                'provider' => $t->account->provider, 'username' => $t->account->username,
                'text' => mb_substr($t->text ?? $t->post->text, 0, 140),
                'url' => $t->external_url, 'published_at' => $t->published_at->toIso8601ZuluString(),
            ] + $metrics + ['engagement' => $known === [] ? null : array_sum($known)];
        });
    }
}
