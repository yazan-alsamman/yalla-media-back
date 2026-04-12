<?php

namespace App\Services;

use App\Http\Controllers\Api\Customer\NotificationController;
use App\Models\Receipt;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class ReceiptApprovalService
{
    public static function approve(int $receiptId, int $actorUserId): Receipt
    {
        DB::transaction(function () use ($receiptId, $actorUserId) {
            $receipt = Receipt::query()
                ->where('id', $receiptId)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->firstOrFail();

            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $receipt->user_id],
                [
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'currency' => 'USD',
                ]
            );
            $wallet->refresh();
            $before = (float) $wallet->balance;
            $amount = (float) $receipt->amount;
            $after = $before + $amount;

            $wallet->balance = $after;
            $wallet->total_deposited = (float) $wallet->total_deposited + $amount;
            $wallet->save();

            Transaction::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $receipt->user_id,
                'performed_by' => $actorUserId,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => 'Receipt approved: '.$receipt->receipt_number,
                'reference' => $receipt->receipt_number,
                'reference_type' => 'receipt',
                'reference_id' => $receipt->id,
                'status' => 'completed',
            ]);

            $receipt->status = 'approved';
            $receipt->approved_by = $actorUserId;
            $receipt->approved_at = now();
            $receipt->save();

            TaskAutomationService::completeReceiptTasks($receipt);
        });

        $r = Receipt::query()->findOrFail($receiptId);
        NotificationController::notifyUser(
            (int) $r->user_id,
            'receipt_approved',
            'Receipt approved',
            'Your receipt was approved and your balance was credited.'
        );

        return $r;
    }

    public static function reject(int $receiptId, int $actorUserId, ?string $reason): Receipt
    {
        $receipt = Receipt::query()
            ->where('id', $receiptId)
            ->where('status', 'pending')
            ->firstOrFail();

        $receipt->status = 'rejected';
        $receipt->approved_by = $actorUserId;
        $receipt->approved_at = now();
        $receipt->rejection_reason = $reason ?? 'Rejected';
        $receipt->save();

        TaskAutomationService::completeReceiptTasks($receipt);

        NotificationController::notifyUser(
            (int) $receipt->user_id,
            'receipt_rejected',
            'Receipt not approved',
            (string) ($receipt->rejection_reason ?? 'Your receipt was rejected.')
        );

        return $receipt;
    }
}
