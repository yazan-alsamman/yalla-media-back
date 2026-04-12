<?php

namespace App\Services\Meta;

use App\Models\CampaignInsight;

class StoredCampaignInsightSummaryService
{
    /**
     * Aggregate stored campaign_insights rows (synced from Meta) for a date window.
     *
     * @return array{days: int, since: string, until: string, impressions: int, clicks: int, spend: float, conversions: int, campaigns_with_data: int, insight_rows: int}
     */
    public function summarize(int $days): array
    {
        $days = max(1, min(90, $days));
        $since = now()->subDays($days)->toDateString();
        $until = now()->toDateString();

        $agg = CampaignInsight::query()
            ->whereBetween('date', [$since, $until])
            ->selectRaw(
                'COALESCE(SUM(impressions), 0) as impressions, COALESCE(SUM(clicks), 0) as clicks, COALESCE(SUM(spend), 0) as spend, COALESCE(SUM(conversions), 0) as conversions, COUNT(DISTINCT campaign_id) as campaigns_with_data, COUNT(*) as insight_rows'
            )
            ->first();

        return [
            'days' => $days,
            'since' => $since,
            'until' => $until,
            'impressions' => (int) ($agg->impressions ?? 0),
            'clicks' => (int) ($agg->clicks ?? 0),
            'spend' => round((float) ($agg->spend ?? 0), 4),
            'conversions' => (int) ($agg->conversions ?? 0),
            'campaigns_with_data' => (int) ($agg->campaigns_with_data ?? 0),
            'insight_rows' => (int) ($agg->insight_rows ?? 0),
        ];
    }
}
