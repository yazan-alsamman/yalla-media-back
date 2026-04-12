<?php

namespace App\Listeners;

use App\Events\CampaignLinked;
use App\Jobs\SendNotificationJob;
use App\Models\Campaign;
use App\Services\TaskAutomationService;
use Illuminate\Support\Facades\Log;

class CampaignLinkedListener
{
    public function handle(CampaignLinked $event): void
    {
        $campaign = Campaign::query()->find($event->campaignId);
        if (! $campaign) {
            return;
        }

        TaskAutomationService::completeCampaignLinkingTasks((int) $campaign->id);

        SendNotificationJob::dispatch(
            (int) $campaign->user_id,
            'campaign',
            'Campaign is active',
            'Your campaign "'.$campaign->name.'" is live after Meta linking.'
        );

        Log::channel('campaign')->info('campaign.linked', [
            'campaign_id' => $campaign->id,
            'actor_id' => $event->actorUserId,
        ]);
    }
}
