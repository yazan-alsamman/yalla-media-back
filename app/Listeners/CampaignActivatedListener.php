<?php

namespace App\Listeners;

use App\Events\CampaignActivated;
use App\Jobs\SendNotificationJob;
use App\Models\Campaign;
use App\Services\TaskAutomationService;
use Illuminate\Support\Facades\Log;

class CampaignActivatedListener
{
    public function handle(CampaignActivated $event): void
    {
        $campaign = Campaign::query()->find($event->campaignId);
        if (! $campaign) {
            return;
        }

        if ($event->source === 'approve') {
            SendNotificationJob::dispatch(
                (int) $campaign->user_id,
                'campaign',
                'Campaign approved',
                'Your campaign "'.$campaign->name.'" is now active.'
            );
            TaskAutomationService::createCampaignTrackingTask($campaign, fromApproval: true);
        } elseif ($event->source === 'complete_linking') {
            TaskAutomationService::createCampaignTrackingTask($campaign, fromApproval: false);
        }

        Log::channel('campaign')->info('campaign.activated', [
            'campaign_id' => $campaign->id,
            'source' => $event->source,
            'actor_id' => $event->actorUserId,
        ]);
    }
}
