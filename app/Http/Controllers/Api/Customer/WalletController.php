<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\TopUpMethod;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Events\TopUpRequested;
use App\Services\TaskAutomationService;
use App\Services\CustomerWalletBalanceStatus;
use App\Services\WalletLowBalanceNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class WalletController extends Controller
{
    private function walletForUser(Request $request): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'currency' => 'USD',
            ]
        );
    }

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->walletForUser($request);

        $pending = Transaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('status', 'pending')
            ->where('type', 'deposit')
            ->sum('amount');

        $pendingTopUpRequests = TopUpRequest::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->sum('amount');

        $startOfMonth = Carbon::now()->startOfMonth();
        $spendThisMonth = Transaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('created_at', '>=', $startOfMonth)
            ->whereIn('type', ['withdrawal', 'campaign_spend'])
            ->sum('amount');

        $u = $request->user();
        $health = CustomerWalletBalanceStatus::compute($u, $wallet);

        WalletLowBalanceNotifier::maybeNotify((int) $u->id, (float) $wallet->balance);

        return response()->json([
            'success' => true,
            'data' => [
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $pending + (float) $pendingTopUpRequests,
                'spending_this_month' => (float) $spendThisMonth,
                'customer_tier' => $u->customer_tier ?? 'normal',
                'active_campaigns_daily_total' => $health['active_campaigns_daily_total'],
                'required_minimum_balance' => $health['required_minimum_balance'],
                'balance_status' => $health['balance_status'],
                'is_balance_critical' => $health['is_balance_critical'],
                'is_low_credit' => $health['is_low_credit'],
            ],
        ]);
    }

    /**
     * Active top-up methods for the mobile app (order + receipt rules).
     */
    public function topUpMethods(Request $request): JsonResponse
    {
        $rows = TopUpMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows->map(fn (TopUpMethod $m) => [
                'id' => $m->id,
                'code' => $m->code,
                'name' => $m->name,
                'description' => $m->description,
                'instructions' => $m->instructions,
                'transfer_hint' => $m->transfer_hint,
                'requires_proof' => (bool) $m->requires_proof,
            ])->values(),
        ]);
    }

    public function topUpRequests(Request $request): JsonResponse
    {
        $rows = TopUpRequest::query()
            ->where('user_id', $request->user()->id)
            ->with(['topUpMethod:id,name'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (TopUpRequest $r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'amount' => (float) $r->amount,
                'notes' => $r->notes,
                'payment_method' => $r->payment_method,
                'top_up_method_id' => $r->top_up_method_id,
                'payment_method_name' => $r->topUpMethod?->name,
                'proof_url' => $r->proof_path ? url('/api/customer/wallet/top-up-requests/'.$r->id.'/proof') : null,
                'status' => $r->status,
                'reject_reason' => $r->reject_reason,
                'created_at' => $r->created_at?->toIso8601String(),
                'updated_at' => $r->updated_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function topUpProof(Request $request, int|string $id)
    {
        $tu = TopUpRequest::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail((int) $id);

        if (! $tu->proof_path || ! Storage::disk('local')->exists($tu->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($tu->proof_path);
    }

    public function transactions(Request $request): JsonResponse
    {
        $wallet = $this->walletForUser($request);

        $query = Transaction::query()
            ->where('wallet_id', $wallet->id)
            ->orderByDesc('created_at');

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->query('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->query('date_to'));
        }

        $rows = $query
            ->limit(100)
            ->get()
            ->values()
            ->map(function (Transaction $t, int $idx) {
                $type = match ($t->type) {
                    'deposit' => 'addition',
                    default => $t->type,
                };

                return [
                    'id' => $t->id,
                    'amount' => (float) $t->amount,
                    'type' => $type,
                    'status' => strtolower((string) $t->status),
                    'order_ref' => $t->reference ?? 'N/A',
                    'number' => $idx + 1,
                    'date' => $t->created_at?->toDateString(),
                    'created_at' => $t->created_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * Customer requests account credit (pending until staff approves).
     * Multipart: top-up request with optional proof depending on method.
     * JSON body without file/method: legacy pending credit request (Transaction).
     */
    public function requestTopUp(Request $request): JsonResponse
    {
        $wantsTopUpRequest = $request->hasFile('proof')
            || $request->filled('top_up_method_id')
            || $request->filled('payment_method');

        if ($wantsTopUpRequest) {
            $data = $request->validate([
                'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
                'notes' => ['nullable', 'string', 'max:500'],
                'top_up_method_id' => ['nullable', 'integer'],
                'payment_method' => ['nullable', 'string', 'max:64'],
            ]);

            $method = null;
            if (! empty($data['top_up_method_id'])) {
                $method = TopUpMethod::query()
                    ->whereKey((int) $data['top_up_method_id'])
                    ->where('is_active', true)
                    ->first();
                if (! $method) {
                    return response()->json([
                        'success' => false,
                        'message' => 'طريقة الشحن غير صالحة أو غير مفعّلة.',
                    ], 422);
                }
            } elseif (! empty($data['payment_method'])) {
                $method = TopUpMethod::query()
                    ->where('code', $data['payment_method'])
                    ->where('is_active', true)
                    ->first();
            }

            $requiresProof = $method ? (bool) $method->requires_proof : true;
            $paymentCode = $method?->code ?? ($data['payment_method'] ?? null);

            $path = null;
            if ($requiresProof) {
                $request->validate([
                    'proof' => ['required', 'file', 'image', 'max:10240'],
                ]);
                $path = $request->file('proof')->store('topups', 'local');
            } elseif ($request->hasFile('proof')) {
                $request->validate([
                    'proof' => ['file', 'image', 'max:10240'],
                ]);
                $path = $request->file('proof')->store('topups', 'local');
            }

            $user = $request->user();

            $row = TopUpRequest::query()->create([
                'user_id' => $user->id,
                'amount' => (float) $data['amount'],
                'notes' => $data['notes'] ?? null,
                'payment_method' => $paymentCode,
                'top_up_method_id' => $method?->id,
                'proof_path' => $path,
                'status' => 'pending',
            ]);

            event(new TopUpRequested($row->id));

            $row->load(['user:id,name,email']);

            return response()->json([
                'success' => true,
                'message' => 'Submitted',
                'data' => [
                    'id' => $row->id,
                    'user_id' => $row->user_id,
                    'user_name' => $row->user?->name,
                    'user_email' => $row->user?->email,
                    'amount' => (float) $row->amount,
                    'notes' => $row->notes,
                    'payment_method' => $row->payment_method,
                    'proof_url' => $row->proof_path
                        ? url('/api/customer/wallet/top-up-requests/'.$row->id.'/proof')
                        : null,
                    'status' => $row->status,
                    'reject_reason' => $row->reject_reason,
                    'created_at' => $row->created_at?->toIso8601String(),
                    'updated_at' => $row->updated_at?->toIso8601String(),
                ],
            ], 201);
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $wallet = $this->walletForUser($request);
        $wallet->refresh();

        $before = (float) $wallet->balance;

        $t = Transaction::query()->create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'performed_by' => null,
            'type' => 'deposit',
            'amount' => (float) $data['amount'],
            'balance_before' => $before,
            'balance_after' => $before,
            'description' => $data['notes'] ?? 'Top-up credit request',
            'reference' => 'REQ-'.now()->format('YmdHis').'-'.$user->id,
            'reference_type' => 'credit_request',
            'reference_id' => $user->id,
            'status' => 'pending',
        ]);

        $t->load('user');
        TaskAutomationService::syncCreditRequestTask($t);

        return response()->json([
            'success' => true,
            'message' => 'Credit request submitted. An administrator will review it.',
            'data' => [
                'id' => $t->id,
                'amount' => (float) $t->amount,
                'status' => 'pending',
            ],
        ], 201);
    }
}
