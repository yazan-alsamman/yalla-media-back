<?php

namespace App\Services\Meta;

use App\Models\AdAccount;
use App\Models\User;

class MetaCampaignGraphService
{
    public function __construct(
        private MetaGraphClient $graph,
        private MetaTokenResolver $tokens,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listCampaigns(AdAccount $account, User $tokenUser): array
    {
        $token = $this->tokens->forAdAccount($account, $tokenUser);
        if (! $token) {
            throw new \RuntimeException('No access token for this ad account.');
        }

        $act = $account->meta_ad_account_id;
        $fields = 'id,name,status,effective_status,daily_budget,lifetime_budget,objective,created_time,updated_time';
        $response = $this->graph->get("{$act}/campaigns", ['fields' => $fields, 'limit' => 100], $token);
        $data = $response['data'] ?? [];

        return is_array($data) ? $data : [];
    }

    public function updateCampaignStatus(string $metaCampaignId, string $status, AdAccount $account, User $tokenUser): array
    {
        $token = $this->tokens->forAdAccount($account, $tokenUser);
        if (! $token) {
            throw new \RuntimeException('No access token for this ad account.');
        }

        return $this->graph->postForm($metaCampaignId, ['status' => $status], $token);
    }

    public function pause(string $metaCampaignId, AdAccount $account, User $tokenUser): array
    {
        return $this->updateCampaignStatus($metaCampaignId, 'PAUSED', $account, $tokenUser);
    }

    public function activate(string $metaCampaignId, AdAccount $account, User $tokenUser): array
    {
        return $this->updateCampaignStatus($metaCampaignId, 'ACTIVE', $account, $tokenUser);
    }
}
