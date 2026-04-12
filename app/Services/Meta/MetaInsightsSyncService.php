<?php

namespace App\Services\Meta;

use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\MetaAd;
use App\Models\MetaAdInsight;
use App\Models\User;
use Carbon\Carbon;

class MetaInsightsSyncService
{
    public function __construct(
        private MetaGraphClient $graph,
        private MetaTokenResolver $tokens,
    ) {}

    public function syncCampaign(Campaign $campaign, User $actingUser): int
    {
        $metaId = $campaign->meta_campaign_id;
        if (! $metaId) {
            throw new \RuntimeException('Campaign has no meta_campaign_id.');
        }

        $account = $campaign->adAccount;
        if (! $account) {
            throw new \RuntimeException('Campaign has no ad account.');
        }

        $owner = $campaign->user ?? $actingUser;
        $token = $this->tokens->forAdAccount($account, $owner);
        if (! $token) {
            throw new \RuntimeException('No access token for insights sync.');
        }

        $days = max(1, min(90, (int) config('yalla.meta_insights_lookback_days', 7)));
        $since = now()->subDays($days)->toDateString();
        $until = now()->toDateString();

        $fields = 'impressions,clicks,spend,reach,cpc,cpm,ctr,frequency,actions';
        $timeRange = json_encode(['since' => $since, 'until' => $until], JSON_THROW_ON_ERROR);

        $response = $this->graph->get(
            "{$metaId}/insights",
            [
                'fields' => $fields,
                'time_increment' => 1,
                'time_range' => $timeRange,
            ],
            $token,
        );

        $rows = $response['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        $count = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $dateStart = $row['date_start'] ?? null;
            if (! is_string($dateStart) || $dateStart === '') {
                continue;
            }
            $date = Carbon::parse($dateStart)->toDateString();

            $spend = (float) ($row['spend'] ?? 0);
            $conversions = $this->sumActionType($row['actions'] ?? null, 'offsite_conversion');
            $costPerConv = $conversions > 0 ? round($spend / $conversions, 4) : null;

            CampaignInsight::query()->updateOrCreate(
                [
                    'campaign_id' => $campaign->id,
                    'date' => $date,
                ],
                [
                    'ad_account_id' => $account->id,
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'clicks' => (int) ($row['clicks'] ?? 0),
                    'reach' => (int) ($row['reach'] ?? 0),
                    'spend' => $spend,
                    'cpc' => isset($row['cpc']) ? (float) $row['cpc'] : null,
                    'cpm' => isset($row['cpm']) ? (float) $row['cpm'] : null,
                    'ctr' => isset($row['ctr']) ? (float) $row['ctr'] : null,
                    'frequency' => isset($row['frequency']) ? (float) $row['frequency'] : null,
                    'conversions' => $conversions,
                    'cost_per_conversion' => $costPerConv,
                    'raw_data' => $row,
                ],
            );
            $count++;
        }

        $campaign->update(['last_synced_at' => now()]);

        return $count;
    }

    public function syncMetaAd(MetaAd $ad, User $actingUser): int
    {
        $account = $ad->adAccount;
        if (! $account) {
            throw new \RuntimeException('Ad has no ad account.');
        }

        $owner = $ad->user ?? $actingUser;
        $token = $this->tokens->forAdAccount($account, $owner);
        if (! $token) {
            throw new \RuntimeException('No access token for ad insights sync.');
        }

        $graphAdId = $ad->meta_ad_id;
        if ($graphAdId === '' || $graphAdId === null) {
            throw new \RuntimeException('Ad has no Meta ad id.');
        }

        $days = max(1, min(90, (int) config('yalla.meta_insights_lookback_days', 7)));
        $since = now()->subDays($days)->toDateString();
        $until = now()->toDateString();

        $fields = 'impressions,clicks,spend,reach,cpc,cpm,ctr,frequency,actions';
        $timeRange = json_encode(['since' => $since, 'until' => $until], JSON_THROW_ON_ERROR);

        $response = $this->graph->get(
            "{$graphAdId}/insights",
            [
                'fields' => $fields,
                'time_increment' => 1,
                'time_range' => $timeRange,
            ],
            $token,
        );

        $rows = $response['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        $count = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $dateStart = $row['date_start'] ?? null;
            if (! is_string($dateStart) || $dateStart === '') {
                continue;
            }
            $date = Carbon::parse($dateStart)->toDateString();

            MetaAdInsight::query()->updateOrCreate(
                [
                    'meta_ad_row_id' => $ad->id,
                    'date' => $date,
                ],
                [
                    'user_id' => $ad->user_id,
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'clicks' => (int) ($row['clicks'] ?? 0),
                    'reach' => (int) ($row['reach'] ?? 0),
                    'spend' => (float) ($row['spend'] ?? 0),
                    'ctr' => isset($row['ctr']) ? (float) $row['ctr'] : null,
                    'conversions' => $this->sumActionType($row['actions'] ?? null, 'offsite_conversion'),
                    'raw_data' => $row,
                ],
            );
            $count++;
        }

        $ad->update(['last_synced_at' => now()]);

        return $count;
    }

    private function sumActionType(mixed $actions, string $contains): int
    {
        if (! is_array($actions)) {
            return 0;
        }
        $sum = 0;
        foreach ($actions as $a) {
            if (! is_array($a)) {
                continue;
            }
            $type = (string) ($a['action_type'] ?? '');
            if ($type !== '' && str_contains($type, $contains)) {
                $sum += (int) ($a['value'] ?? 0);
            }
        }

        return $sum;
    }
}
