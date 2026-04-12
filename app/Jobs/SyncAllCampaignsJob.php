<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Support\YallaJobConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Parent scheduler job: dispatches one SyncCampaignInsightsJob per eligible campaign.
 */
class SyncAllCampaignsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function tries(): int
    {
        return YallaJobConfig::triesAndBackoff('sync_all_campaigns')[0];
    }

    public function backoff(): array
    {
        return YallaJobConfig::triesAndBackoff('sync_all_campaigns')[1];
    }

    public function handle(): void
    {
        Campaign::query()
            ->whereNotNull('meta_campaign_id')
            ->whereHas('user')
            ->whereHas('adAccount')
            ->orderBy('id')
            ->chunkById(100, function ($campaigns): void {
                $childQueue = $this->queue ?: (string) config('yalla.meta_sync_queue', 'meta-sync');
                foreach ($campaigns as $campaign) {
                    SyncCampaignInsightsJob::dispatch((int) $campaign->id)
                        ->onQueue($childQueue);
                }
            });
    }
}