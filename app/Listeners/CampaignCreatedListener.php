<?php

namespace App\Listeners;

use App\Events\CampaignCreated;
use App\Jobs\SendNotificationJob;
use App\Models\Campaign;
use App\Models\User;
use App\Services\TaskAutomationService;
use Illuminate\Support\Facades\Log;

class CampaignCreatedListener
{
    public function handle(CampaignCreated $event): void
    {
        try {
            $campaign = Campaign::query()->find($event->campaignId);
            if (! $campaign) {
                return;
            }

            TaskAutomationService::syncCampaignLinkingTask($campaign);

            $user = User::query()->find($event->submitterUserId);
            if ($user) {
                SendNotificationJob::dispatch(
                    $user->id,
                    'campaign',
                    'Campaign submitted',
                    'Your campaign "'.$campaign->name.'" is waiting for an employee to complete Meta linking. It is not active yet.'
                );
                TaskAutomationService::notifyUsersWithRoles(
                    ['admin', 'super_admin'],
                    'Campaign pending linking',
                    $user->name.' created "'.$campaign->name.'" (pending Meta link).',
                    'campaign'
                );
                SendNotificationJob::dispatch(
                    $user->id,
                    'wallet',
                    'Time to top up',
                    'اشحن رصيدك في الفوترة لتشغيل الإعلانات بعد اكتمال الربط. · Top up your wallet in Billing so "'.$campaign->name.'" can run once Meta linking is done.'
                );
            }

            Log::channel('campaign')->info('campaign.created', [
                'campaign_id' => $campaign->id,
                'user_id' => $event->submitterUserId,
            ]);
        } catch (\Throwable $e) {
            Log::channel('campaign')->error('campaign.created.listener_failed', [
                'campaign_id' => $event->campaignId,
                'user_id' => $event->submitterUserId,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
