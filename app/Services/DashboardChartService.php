<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignInsight;
use Illuminate\Support\Carbon;

class DashboardChartService
{
    /** @return array<int, array{month: string, spending: float, clicks: int}> */
    public static function spendClicksSeries(?int $customerUserId = null, int $monthsBack = 6): array
    {
        $series = [];
        for ($i = $monthsBack - 1; $i >= 0; $i--) {
            /** @var Carbon $start */
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();

            $campaignQuery = Campaign::query()->whereBetween('updated_at', [$start, $end]);
            if ($customerUserId !== null) {
                $campaignQuery->where('user_id', $customerUserId);
            }
            $spending = (float) $campaignQuery->sum('amount_spent');

            $insightQuery = CampaignInsight::query()->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
            if ($customerUserId !== null) {
                $insightQuery->whereHas('campaign', fn ($q) => $q->where('user_id', $customerUserId));
            }
            $clicks = (int) $insightQuery->sum('clicks');

            $series[] = [
                'month' => $start->format('Y-m'),
                'spending' => round($spending, 2),
                'clicks' => $clicks,
            ];
        }

        return $series;
    }

    /**
     * Pie slices for campaign status distribution.
     *
     * @return array<int, array{name: string, value: int, color: string}>
     */
    public static function campaignStatusDistribution(): array
    {
        $rows = Campaign::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $palette = [
            'active' => '#1fb889',
            'approved' => '#22c55e',
            'pending_approval' => '#f6b415',
            'draft' => '#94a3b8',
            'paused' => '#6366f1',
            'completed' => '#3d7cf3',
            'rejected' => '#f35864',
            'cancelled' => '#9ca3af',
        ];

        $out = [];
        foreach ($rows as $status => $count) {
            $out[] = [
                'name' => str_replace('_', ' ', (string) $status),
                'value' => (int) $count,
                'color' => $palette[(string) $status] ?? '#a78bfa',
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array{name: string, value: int, color: string}>
     */
    public static function campaignStatusDistributionForUser(int $userId): array
    {
        $rows = Campaign::query()
            ->where('user_id', $userId)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $palette = [
            'active' => '#1fb889',
            'approved' => '#22c55e',
            'pending_approval' => '#f6b415',
            'draft' => '#94a3b8',
            'paused' => '#6366f1',
            'completed' => '#3d7cf3',
            'rejected' => '#f35864',
            'cancelled' => '#9ca3af',
        ];

        $out = [];
        foreach ($rows as $status => $count) {
            $out[] = [
                'name' => str_replace('_', ' ', (string) $status),
                'value' => (int) $count,
                'color' => $palette[(string) $status] ?? '#a78bfa',
            ];
        }

        return $out;
    }
}
