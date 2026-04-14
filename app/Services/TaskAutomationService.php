<?php

namespace App\Services;

use App\Jobs\SendNotificationJob;
use App\Models\AccountRequest;
use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\Receipt;
use App\Models\Task;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;

class TaskAutomationService
{
    private static function taskSlaDue(): Carbon
    {
        $hours = max(1, (int) config('yalla.task_sla_hours', 48));

        return now()->addHours($hours);
    }

    public static function pickLinkingEmployee(): ?User
    {
        $q = User::query()->role('employee')->where('status', 'active')
            ->whereIn('employee_type', ['linking', 'campaign_linking']);

        return $q->orderBy('id')->first()
            ?? User::query()->role('employee')->where('status', 'active')->orderBy('id')->first();
    }

    public static function pickTrackingEmployee(): ?User
    {
        $q = User::query()->role('employee')->where('status', 'active')
            ->whereIn('employee_type', ['tracking', 'campaign_tracking']);

        return $q->orderBy('id')->first()
            ?? User::query()->role('employee')->where('status', 'active')->orderBy('id')->first();
    }

    /**
     * @param  array<int, string>  $roles
     */
    public static function notifyUsersWithRoles(array $roles, string $title, string $body, string $type = 'admin_alert'): void
    {
        $users = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->orderBy('id')
            ->get();

        foreach ($users as $u) {
            SendNotificationJob::dispatch((int) $u->id, $type, $title, $body);
        }
    }

    public static function defaultAccountant(): ?User
    {
        return User::query()->role('accountant')->orderBy('id')->first()
            ?? User::query()->role('admin')->orderBy('id')->first();
    }

    public static function defaultCampaignReviewer(): ?User
    {
        return User::query()->role('employee')->orderBy('id')->first()
            ?? User::query()->role('admin')->orderBy('id')->first();
    }

    public static function firstAdminUser(): ?User
    {
        return User::query()->role('admin')->orderBy('id')->first()
            ?? User::query()->role('super_admin')->orderBy('id')->first();
    }

    public static function notifyTaskAssigned(Task $task, User $assignee): void
    {
        $body = $task->description ? mb_substr((string) $task->description, 0, 240) : 'Open Tasks to view details.';
        SendNotificationJob::dispatch(
            $assignee->id,
            'task_assigned',
            'New task: '.$task->title,
            $body
        );
    }

    public static function syncReceiptReviewTask(Receipt $receipt): void
    {
        $assignee = self::defaultAccountant();
        if (! $assignee) {
            return;
        }

        $exists = Task::query()
            ->where('receipt_id', $receipt->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $receipt->loadMissing('customer');
        $customer = $receipt->customer;

        $task = Task::create([
            'title' => 'Verify receipt upload — '.($customer?->name ?? 'Customer'),
            'description' => 'Amount: '.$receipt->amount.' · '.$receipt->receipt_number,
            'type' => 'accounting',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee->id,
            'receipt_id' => $receipt->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        self::notifyTaskAssigned($task, $assignee);
    }

    public static function syncCreditRequestTask(Transaction $t): void
    {
        if ($t->reference_type !== 'credit_request' || $t->status !== 'pending' || $t->type !== 'deposit') {
            return;
        }

        $assignee = self::defaultAccountant();
        if (! $assignee) {
            return;
        }

        $exists = Task::query()
            ->where('transaction_id', $t->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $t->loadMissing('user');

        $task = Task::create([
            'title' => 'Review credit top-up — '.($t->user?->name ?? 'Customer'),
            'description' => 'Amount: '.$t->amount.' · '.$t->reference,
            'type' => 'accounting',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee->id,
            'transaction_id' => $t->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        self::notifyTaskAssigned($task, $assignee);
    }

    public static function syncCampaignReviewTask(Campaign $campaign): void
    {
        if ($campaign->status !== 'pending_approval') {
            return;
        }

        $assignee = self::defaultCampaignReviewer();
        if (! $assignee) {
            return;
        }

        $exists = Task::query()
            ->where('campaign_id', $campaign->id)
            ->where('type', 'campaign_uploading')
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $campaign->loadMissing('user');

        $task = Task::create([
            'title' => 'Approve campaign — '.$campaign->name,
            'description' => 'Pending approval from customer '.$campaign->user?->name,
            'type' => 'campaign_uploading',
            'status' => 'pending',
            'priority' => 'medium',
            'assigned_to' => $assignee->id,
            'campaign_id' => $campaign->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        self::notifyTaskAssigned($task, $assignee);
    }

    public static function syncAdAccountLinkingTask(AdAccount $account): void
    {
        if ($account->status !== 'pending_link') {
            return;
        }

        $exists = Task::query()
            ->where('ad_account_id', $account->id)
            ->where('type', 'ad_account_linking')
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $account->loadMissing('user');
        $assignee = self::pickLinkingEmployee();

        $snapshot = [
            'ad_account_id' => $account->id,
            'name' => $account->name,
            'meta_ad_account_id' => $account->meta_ad_account_id,
            'platform' => $account->platform,
            'customer' => $account->user?->name,
            'customer_email' => $account->user?->email,
        ];

        $task = Task::create([
            'title' => 'Link Meta ad account: '.$account->name,
            'description' => json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'type' => 'ad_account_linking',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee?->id,
            'ad_account_id' => $account->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        if ($assignee) {
            self::notifyTaskAssigned($task, $assignee);
            SendNotificationJob::dispatch(
                $assignee->id,
                'task',
                'New ad account needs Meta linking',
                'Customer '.$account->user?->name.' added "'.$account->name.'". Complete linking to activate.'
            );
        }

        if ($account->user_id) {
            SendNotificationJob::dispatch(
                (int) $account->user_id,
                'ad_account',
                'Ad account pending linking',
                'Your ad account "'.$account->name.'" was received. Our team will link it with Meta and activate it shortly.'
            );
        }
    }

    public static function syncCampaignLinkingTask(Campaign $campaign): void
    {
        if ($campaign->status !== 'pending_linking') {
            return;
        }

        $exists = Task::query()
            ->where('campaign_id', $campaign->id)
            ->where('type', 'campaign_linking')
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $campaign->loadMissing(['user', 'campaignType']);
        $assignee = self::pickLinkingEmployee();

        $snapshot = [
            'campaign_id' => $campaign->id,
            'name' => $campaign->name,
            'budget' => (float) $campaign->budget,
            'daily_budget' => $campaign->daily_budget !== null ? (float) $campaign->daily_budget : null,
            'ad_account_id' => $campaign->ad_account_id,
            'campaign_type' => $campaign->campaignType?->display_name ?? $campaign->campaignType?->name,
            'description' => $campaign->description,
            'customer' => $campaign->user?->name,
            'customer_email' => $campaign->user?->email,
        ];

        $task = Task::create([
            'title' => 'Link Meta ad account: '.$campaign->name,
            'description' => json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'type' => 'campaign_linking',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee?->id,
            'campaign_id' => $campaign->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        if ($assignee) {
            self::notifyTaskAssigned($task, $assignee);
            SendNotificationJob::dispatch(
                $assignee->id,
                'task',
                'New campaign needs linking',
                'Customer '.$campaign->user?->name.' created "'.$campaign->name.'". Complete Meta linking to activate.'
            );
        }
    }

    public static function completeCampaignLinkingTasks(int $campaignId): void
    {
        Task::query()
            ->where('campaign_id', $campaignId)
            ->where('type', 'campaign_linking')
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'completed',
                'notes' => 'Meta linking completed',
                'completed_at' => now(),
            ]);
    }

    public static function createCampaignTrackingTask(Campaign $campaign, bool $fromApproval = false): void
    {
        $tracker = self::pickTrackingEmployee();
        if (! $tracker) {
            return;
        }

        $campaign->loadMissing('user');

        $description = json_encode([
            'campaign_id' => $campaign->id,
            'customer_id' => $campaign->user_id,
            'customer_name' => $campaign->user?->name,
            'meta_link' => $campaign->meta_link,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $task = Task::create([
            'title' => 'Track performance: '.$campaign->name,
            'description' => $description,
            'type' => 'campaign_tracking',
            'status' => 'pending',
            'priority' => 'medium',
            'assigned_to' => $tracker->id,
            'campaign_id' => $campaign->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        self::notifyTaskAssigned($task, $tracker);
        $trackerBody = $fromApproval
            ? '"'.$campaign->name.'" was approved and is active.'
            : '"'.$campaign->name.'" is active. Monitor spend, status, and Meta performance.';
        SendNotificationJob::dispatch(
            $tracker->id,
            'task',
            'Campaign ready for tracking',
            $trackerBody
        );
    }

    public static function cancelCampaignWorkflowTasks(int $campaignId, ?string $reason = null): void
    {
        $note = $reason ? 'Cancelled: '.$reason : 'Cancelled: campaign rejected';

        Task::query()
            ->where('campaign_id', $campaignId)
            ->whereIn('type', ['campaign_linking', 'campaign_tracking'])
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'cancelled',
                'notes' => $note,
            ]);
    }

    public static function syncTopUpReviewTask(TopUpRequest $row): void
    {
        $assignee = self::defaultAccountant();
        if (! $assignee) {
            return;
        }

        $exists = Task::query()
            ->where('top_up_request_id', $row->id)
            ->where('type', 'top_up_review')
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $row->loadMissing('user');
        $user = $row->user;

        $description = json_encode([
            'top_up_request_id' => $row->id,
            'amount' => (float) $row->amount,
            'notes' => $row->notes,
            'payment_method' => $row->payment_method,
            'proof_url' => $row->proof_path,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $task = Task::create([
            'title' => 'Review top-up: '.($user?->name ?? 'Customer').' — '.$row->amount,
            'description' => $description,
            'type' => 'top_up_review',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee->id,
            'top_up_request_id' => $row->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        self::notifyTaskAssigned($task, $assignee);
        SendNotificationJob::dispatch(
            $assignee->id,
            'task',
            'Top-up needs review',
            ($user?->name ?? 'Customer').' submitted '.$row->amount.'. Open Tasks to approve or reject.'
        );
    }

    public static function completeTopUpReviewTasks(int $topUpRequestId): void
    {
        Task::query()
            ->where('top_up_request_id', $topUpRequestId)
            ->where('type', 'top_up_review')
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'completed',
                'notes' => 'Approved — wallet credited',
                'completed_at' => now(),
            ]);
    }

    public static function cancelTopUpReviewTasks(int $topUpRequestId, ?string $reason = null): void
    {
        $note = $reason ? 'Rejected: '.$reason : 'Rejected';

        Task::query()
            ->where('top_up_request_id', $topUpRequestId)
            ->where('type', 'top_up_review')
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'cancelled',
                'notes' => $note,
            ]);
    }

    public static function completeReceiptTasks(Receipt $receipt): void
    {
        Task::query()
            ->where('receipt_id', $receipt->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
    }

    public static function completeCreditTasks(?int $transactionId): void
    {
        if ($transactionId === null) {
            return;
        }
        Task::query()
            ->where('transaction_id', $transactionId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
    }

    public static function completeCampaignTasks(int $campaignId): void
    {
        Task::query()
            ->where('campaign_id', $campaignId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
    }

    public static function syncAccountRequestTask(AccountRequest $row): void
    {
        $assignee = self::firstAdminUser();
        if (! $assignee) {
            return;
        }

        $exists = Task::query()
            ->where('account_request_id', $row->id)
            ->where('type', 'account_request_review')
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
        if ($exists) {
            return;
        }

        $task = Task::create([
            'title' => 'طلب إنشاء حساب — '.$row->full_name,
            'description' => json_encode([
                'account_request_id' => $row->id,
                'full_name' => $row->full_name,
                'whatsapp' => $row->whatsapp,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'type' => 'account_request_review',
            'status' => 'pending',
            'priority' => 'high',
            'assigned_to' => $assignee->id,
            'account_request_id' => $row->id,
            'created_by' => null,
            'due_date' => self::taskSlaDue(),
        ]);

        self::notifyTaskAssigned($task, $assignee);
    }

    public static function completeAccountRequestTasks(int $accountRequestId): void
    {
        Task::query()
            ->where('account_request_id', $accountRequestId)
            ->where('type', 'account_request_review')
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
                'notes' => 'تم قبول الطلب وإنشاء الحساب',
            ]);
    }

    public static function cancelAccountRequestTasks(int $accountRequestId, ?string $reason = null): void
    {
        $note = $reason ? 'مرفوض: '.$reason : 'مرفوض';

        Task::query()
            ->where('account_request_id', $accountRequestId)
            ->where('type', 'account_request_review')
            ->whereIn('status', ['pending', 'in_progress'])
            ->update([
                'status' => 'cancelled',
                'notes' => $note,
            ]);
    }
}
