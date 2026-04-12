<?php

namespace App\Http\Controllers\Api\Accountant;

use App\Events\TopUpApproved;
use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\TaskAutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TopUpRequestController extends Controller
{
    private function walletBalanceForUser(int $userId): float
    {
        $v = Wallet::query()->where('user_id', $userId)->value('balance');

        return $v !== null ? (float) $v : 0.0;
    }

    private function serialize(TopUpRequest $r): array
    {
        $r->loadMissing(['user:id,name,email', 'topUpMethod:id,code,name,requires_proof']);

        return [
            'id' => $r->id,
            'user_id' => $r->user_id,
            'user_name' => $r->user?->name,
            'user_email' => $r->user?->email,
            'amount' => (float) $r->amount,
            'notes' => $r->notes,
            'payment_method' => $r->payment_method,
            'top_up_method_id' => $r->top_up_method_id,
            'payment_method_name' => $r->topUpMethod?->name,
            'proof_url' => $r->proof_path ? url('/api/accountant/top-up-requests/'.$r->id.'/proof') : null,
            'status' => $r->status,
            'reject_reason' => $r->reject_reason,
            'created_at' => $r->created_at?->toIso8601String(),
            'updated_at' => $r->updated_at?->toIso8601String(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $p = max(1, (int) $request->get('page', 1));
        $query = TopUpRequest::query()->with(['user:id,name,email'])->orderByDesc('created_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        $paginator = $query->paginate(20, ['*'], 'page', $p);

        return response()->json([
            'success' => true,
            'data' => collect($paginator->items())->map(fn (TopUpRequest $r) => $this->serialize($r))->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function show(int|string $id): JsonResponse
    {
        $row = TopUpRequest::query()
            ->with(['user:id,name,email'])
            ->findOrFail((int) $id);

        return response()->json([
            'success' => true,
            'data' => $this->serialize($row),
        ]);
    }

    public function proof(int|string $id): StreamedResponse
    {
        $tu = TopUpRequest::query()->findOrFail((int) $id);

        if (! $tu->proof_path || ! Storage::disk('local')->exists($tu->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($tu->proof_path);
    }

    public function approve(Request $request, int|string $id): JsonResponse
    {
        $result = DB::transaction(function () use ($id, $request): array {
            $tu = TopUpRequest::query()->whereKey((int) $id)->lockForUpdate()->first();
            if (! $tu) {
                return ['error' => 'missing'];
            }

            if ($tu->status === 'approved') {
                return ['idempotent' => true, 'amount' => (float) $tu->amount];
            }

            if ($tu->status !== 'pending') {
                return ['error' => 'not_pending'];
            }

            if (Transaction::query()->where('source_top_up_request_id', $tu->id)->exists()) {
                $tu->update(['status' => 'approved']);

                return ['idempotent' => true, 'amount' => (float) $tu->amount];
            }

            $amt = (float) $tu->amount;
            $wallet = Wallet::query()
                ->where('user_id', $tu->user_id)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                Wallet::query()->create([
                    'user_id' => $tu->user_id,
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'currency' => 'USD',
                ]);
                $wallet = Wallet::query()
                    ->where('user_id', $tu->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $before = (float) $wallet->balance;
            $after = $before + $amt;

            $wallet->balance = $after;
            $wallet->total_deposited = (float) $wallet->total_deposited + $amt;
            $wallet->save();

            Transaction::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $tu->user_id,
                'performed_by' => $request->user()->id,
                'type' => 'deposit',
                'amount' => $amt,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => 'Top-up approved (request #'.$tu->id.')',
                'reference' => 'TOPUP-'.$tu->id,
                'reference_type' => 'top_up_request',
                'reference_id' => $tu->id,
                'source_top_up_request_id' => $tu->id,
                'status' => 'completed',
            ]);

            $tu->update(['status' => 'approved']);

            return ['success' => true, 'amount' => $amt];
        });

        if (isset($result['error'])) {
            $status = $result['error'] === 'missing' ? 404 : 422;

            return response()->json([
                'success' => false,
                'message' => 'Top-up request not found or already processed',
            ], $status);
        }

        $tu = TopUpRequest::query()->with(['user:id,name,email'])->findOrFail((int) $id);

        if (! empty($result['idempotent'])) {
            TaskAutomationService::completeTopUpReviewTasks((int) $id);

            $payload = $this->serialize($tu);
            $payload['customer_wallet_balance'] = $this->walletBalanceForUser((int) $tu->user_id);

            return response()->json([
                'success' => true,
                'data' => $payload,
            ]);
        }

        event(new TopUpApproved((int) $id, (int) $request->user()->id, (float) $result['amount']));

        $tu->refresh();
        $tu->load(['user:id,name,email']);

        $payload = $this->serialize($tu);
        $payload['customer_wallet_balance'] = $this->walletBalanceForUser((int) $tu->user_id);

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    public function reject(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $tu = TopUpRequest::query()->findOrFail((int) $id);
        if ($tu->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Top-up request not found or already processed',
            ], 404);
        }

        $reason = $data['reason'] ?? 'Rejected';
        $tu->update([
            'status' => 'rejected',
            'reject_reason' => $reason,
        ]);

        TaskAutomationService::cancelTopUpReviewTasks((int) $tu->id, $reason);

        SendNotificationJob::dispatch(
            (int) $tu->user_id,
            'billing',
            'Top-up rejected',
            $reason ?: 'Your top-up request was rejected. No balance was added.'
        );

        $tu->refresh();
        $tu->load(['user:id,name,email']);

        return response()->json([
            'success' => true,
            'data' => $this->serialize($tu),
        ]);
    }
}
