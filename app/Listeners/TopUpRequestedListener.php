<?php

namespace App\Listeners;

use App\Events\TopUpRequested;
use App\Jobs\SendNotificationJob;
use App\Models\TopUpRequest;
use App\Services\TaskAutomationService;
use Illuminate\Support\Facades\Log;

class TopUpRequestedListener
{
    public function handle(TopUpRequested $event): void
    {
        $row = TopUpRequest::query()->find($event->topUpRequestId);
        if (! $row) {
            return;
        }

        TaskAutomationService::syncTopUpReviewTask($row);

        $row->loadMissing('user');
        $user = $row->user;
        if ($user) {
            SendNotificationJob::dispatch(
                $user->id,
                'billing',
                'Top-up submitted',
                'Your top-up of '.$row->amount.' is pending accountant approval. No balance was added yet.'
            );
            TaskAutomationService::notifyUsersWithRoles(
                ['accountant', 'admin', 'super_admin'],
                'New top-up request',
                $user->name.' submitted '.$row->amount.' with payment proof.',
                'task'
            );
        }

        Log::channel('wallet')->info('wallet.top_up_requested', [
            'top_up_request_id' => $row->id,
            'user_id' => $row->user_id,
            'amount' => (string) $row->amount,
        ]);
    }
}
