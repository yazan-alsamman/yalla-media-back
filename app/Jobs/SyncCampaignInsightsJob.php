<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Services\Meta\MetaInsightsSyncService;
use App\Support\YallaJobConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncCampaignInsightsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $campaignId
    ) {}

    public function tries(): int
    {
        return YallaJobConfig::triesAndBackoff('sync_campaign_insights')[0];
    }

    public function backoff(): array
    {
        return YallaJobConfig::triesAndBackoff('sync_campaign_insights')[1];
    }

    public function handle(MetaInsightsSyncService $insights): void
    {
        $campaign = Campaign::query()
            ->whereKey($this->campaignId)
            ->whereNotNull('meta_campaign_id')
            ->with(['user', 'adAccount'])
            ->first();

        if (! $campaign || ! $campaign->user || ! $campaign->adAccount) {
            return;
        }

        try {
            $insights->syncCampaign($campaign, $campaign->user);
        } catch (Throwable $e) {
            Log::channel('meta')->error('meta.insights.sync_failed', [
                'campaign_id' => $this->campaignId,
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);
            throw $e;
        }
    }
}
