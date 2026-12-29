<?php

namespace App\Modules\Campaigns\Services;

use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Campaigns\Models\Conversion;
use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Posts\Models\Post;
use Illuminate\Support\Facades\DB;

/** Cliques e vendas são contados separadamente: clique nunca vira venda. */
class Results
{
    public function campaign(Campaign $campaign): array
    {
        $conversions = Conversion::where('campaign_id', $campaign->id);
        $revenue = (int) (clone $conversions)->sum('amount_cents');
        $count = (clone $conversions)->count();
        $commissions = (int) (clone $conversions)->sum('commission_cents');
        $fees = (int) DB::table('campaign_creators')->where('campaign_id', $campaign->id)->sum('fee_cents');
        $cost = $fees + $commissions;

        return [
            'clicks' => (int) TrackingLink::where('campaign_id', $campaign->id)->sum('clicks'),
            'conversions' => $count,
            'revenue_cents' => $revenue,
            'fees_cents' => $fees,
            'commissions_cents' => $commissions,
            'cost_cents' => $cost,
            // Sem custo ou sem nenhuma venda registrada, o ROI é desconhecido, não zero.
            'roi' => $cost > 0 && $count > 0 ? round(($revenue - $cost) / $cost, 4) : null,
            'revenue_goal_progress' => $campaign->revenue_goal_cents
                ? round($revenue / $campaign->revenue_goal_cents, 4) : null,
            'posts' => Post::where('campaign_id', $campaign->id)->count(),
        ];
    }

    public function creator(string $creatorId, ?string $campaignId = null): array
    {
        $scope = fn ($q) => $q->where('creator_id', $creatorId)
            ->when($campaignId, fn ($q) => $q->where('campaign_id', $campaignId));
        $conversions = $scope(Conversion::query());

        return [
            'clicks' => (int) $scope(TrackingLink::query())->sum('clicks'),
            'conversions' => (clone $conversions)->count(),
            'revenue_cents' => (int) (clone $conversions)->sum('amount_cents'),
            'commissions_cents' => (int) (clone $conversions)->sum('commission_cents'),
        ];
    }
}
