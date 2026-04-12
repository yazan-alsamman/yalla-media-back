<?php

namespace App\Services\Meta;

use App\Models\AdAccount;
use App\Models\MetaAd;
use App\Models\MetaAdSet;
use App\Models\User;

class MetaAdStructureSyncService
{
    public function __construct(
        private MetaGraphClient $graph,
        private MetaTokenResolver $tokens,
    ) {}

    public function syncAdSets(string $metaCampaignId, AdAccount $account, User $user): int
    {
        $token = $this->tokens->forAdAccount($account, $user);
        if (! $token) {
            throw new \RuntimeException('No access token.');
        }

        $fields = 'id,name,status,effective_status,daily_budget';
        $response = $this->graph->get(
            "{$metaCampaignId}/adsets",
            ['fields' => $fields, 'limit' => 100],
            $token,
        );
        $rows = $response['data'] ?? [];
        if (! is_array($rows)) {
            return 0;
        }

        $n = 0;
        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }
            MetaAdSet::query()->updateOrCreate(
                [
                    'meta_ad_set_id' => (string) $row['id'],
                ],
                [
                    'user_id' => $user->id,
                    'ad_account_id' => $account->id,
                    'meta_campaign_id' => $metaCampaignId,
                    'name' => isset($row['name']) ? (string) $row['name'] : null,
                    'status' => isset($row['status']) ? (string) $row['status'] : null,
                    'effective_status' => isset($row['effective_status']) ? (string) $row['effective_status'] : null,
                    'daily_budget' => isset($row['daily_budget']) ? (float) $row['daily_budget'] / 100 : null,
                    'raw_snapshot' => $row,
                    'last_synced_at' => now(),
                ],
            );
            $n++;
        }

        return $n;
    }

    public function syncAdsForAdSet(MetaAdSet $adSet, User $user): int
    {
        $account = $adSet->adAccount;
        $token = $this->tokens->forAdAccount($account, $user);
        if (! $token) {
            throw new \RuntimeException('No access token.');
        }

        $fields = 'id,name,status,effective_status';
        $response = $this->graph->get(
            "{$adSet->meta_ad_set_id}/ads",
            ['fields' => $fields, 'limit' => 100],
            $token,
        );
        $rows = $response['data'] ?? [];
        if (! is_array($rows)) {
            return 0;
        }

        $n = 0;
        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['id'])) {
                continue;
            }
            $summary = isset($row['name']) ? (string) $row['name'] : null;

            MetaAd::query()->updateOrCreate(
                [
                    'meta_ad_id' => (string) $row['id'],
                ],
                [
                    'user_id' => $user->id,
                    'ad_account_id' => $account->id,
                    'meta_ad_set_id' => $adSet->id,
                    'name' => isset($row['name']) ? (string) $row['name'] : null,
                    'status' => isset($row['status']) ? (string) $row['status'] : null,
                    'effective_status' => isset($row['effective_status']) ? (string) $row['effective_status'] : null,
                    'creative_summary' => $summary !== null && $summary !== '' ? mb_substr($summary, 0, 500) : null,
                    'raw_snapshot' => $row,
                    'last_synced_at' => now(),
                ],
            );
            $n++;
        }

        return $n;
    }
}
