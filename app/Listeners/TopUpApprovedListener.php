<?php

namespace App\Listeners;

use App\Events\TopUpApproved;
use App\Jobs\SendNotificationJob;
use App\Models\TopUpRequest;
use App\Services\TaskAutomationService;
use Illuminate\Support\Facades\Log;

class TopUpApprovedListener
{
    public function handle(TopUpApproved $event): void
    {
        $tu = TopUpRequest::query()->find($event->topUpRequestId);
        if (! $tu) {
            return;
        }

        TaskAutomationService::completeTopUpReviewTasks((int) $tu->id);

        SendNotificationJob::dispatch(
            (int) $tu->user_id,
            'billing',
            'Top-up approved',
            $event->amount.' has been credited to your wallet.'
        );

        Log::channel('wallet')->info('wallet.top_up_approved', [
            'top_up_request_id' => $tu->id,
            'user_id' => $tu->user_id,
            'amount' => (string) $event->amount,
            'actor_id' => $event->actorUserId,
        ]);
    }
}
