<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\TaskAutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletManagementController extends Controller
{
    public function topUp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = User::query()->with('wallet')->findOrFail($data['user_id']);

        if (! $customer->hasRole('customer')) {
            return response()->json([
                'success' => false,
                'message' => 'Top-up is only allowed for customer accounts.',
            ], 422);
        }

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $customer->id],
            [
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'currency' => 'USD',
            ]
        );

        $admin = $request->user();

        $row = DB::transaction(function () use ($wallet, $customer, $admin, $data) {
            $wallet->refresh();
            $before = (float) $wallet->balance;
            $amount = (float) $data['amount'];
            $after = $before + $amount;

            $wallet->balance = $after;
            $wallet->total_deposited = (float) $wallet->total_deposited + $amount;
            $wallet->save();

            return Transaction::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $customer->id,
                'performed_by' => $admin->id,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => $data['description'] ?? 'Admin wallet top-up',
                'reference' => 'ADM-'.now()->format('YmdHis'),
                'reference_type' => 'admin_topup',
                'reference_id' => $admin->id,
                'status' => 'completed',
            ]);
        });

        $newBalance = (float) Wallet::query()->where('user_id', $customer->id)->value('balance');

        return response()->json([
            'success' => true,
            'message' => 'Top-up recorded',
            'data' => [
                'transaction_id' => $row->id,
                'new_balance' => $newBalance,
            ],
        ]);
    }

    public function pendingRequests(Request $request): JsonResponse
    {
        $rows = Transaction::query()
            ->with(['user:id,name,email'])
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->where('reference_type', 'credit_request')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(250)
            ->get()
            ->map(fn (Transaction $t) => [
                'id' => $t->id,
                'user_id' => $t->user_id,
                'user_name' => $t->user?->name,
                'user_email' => $t->user?->email,
                'amount' => (float) $t->amount,
                'description' => $t->description,
                'created_at' => $t->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function approvePendingRequest(Request $request, int|string $id): JsonResponse
    {
        $admin = $request->user();

        $result = DB::transaction(function () use ($id, $admin) {
            $t = Transaction::query()
                ->where('id', $id)
                ->where('type', 'deposit')
                ->lockForUpdate()
                ->first();

            if (! $t) {
                return ['error' => 'missing'];
            }

            if ($t->status === 'completed' && $t->reference_type === 'credit_request') {
                return ['idempotent' => true, 'transaction' => $t];
            }

            if ($t->status !== 'pending' || $t->reference_type !== 'credit_request') {
                return ['error' => 'bad_state'];
            }

            $wallet = Wallet::query()->where('id', $t->wallet_id)->lockForUpdate()->firstOrFail();

            $before = (float) $wallet->balance;
            $amount = (float) $t->amount;
            $after = $before + $amount;

            $wallet->balance = $after;
            $wallet->total_deposited = (float) $wallet->total_deposited + $amount;
            $wallet->save();

            $t->balance_before = $before;
            $t->balance_after = $after;
            $t->status = 'completed';
            $t->performed_by = $admin->id;
            $t->save();

            return ['ok' => true, 'transaction' => $t];
        });

        if (isset($result['error'])) {
            $status = $result['error'] === 'missing' ? 404 : 422;

            return response()->json([
                'success' => false,
                'message' => $result['error'] === 'missing'
                    ? 'Request not found'
                    : 'Request cannot be approved in its current state',
            ], $status);
        }

        $transaction = $result['transaction'] ?? null;
        if (! $transaction instanceof Transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Unexpected approval state',
            ], 500);
        }

        TaskAutomationService::completeCreditTasks((int) $transaction->id);

        return response()->json([
            'success' => true,
            'message' => 'Credit request approved',
            'data' => ['id' => $transaction->id],
        ]);
    }

    public function rejectPendingRequest(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $t = Transaction::query()
            ->where('id', $id)
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->firstOrFail();

        $reason = $data['reason'] ?? 'Rejected by admin';
        $t->status = 'failed';
        $t->description = trim(($t->description ?? '').' | Rejected: '.$reason);
        $t->performed_by = $request->user()->id;
        $t->save();

        TaskAutomationService::completeCreditTasks((int) $t->id);

        return response()->json([
            'success' => true,
            'message' => 'Credit request rejected',
            'data' => ['id' => $t->id],
        ]);
    }
}
