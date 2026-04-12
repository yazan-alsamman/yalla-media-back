<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsPulseController extends Controller
{
    public function pulse(Request $request): JsonResponse
    {
        $days = max(1, (int) $request->query('inactive_days', 30));
        $threshold = (float) config('yalla.low_balance_threshold', 15);
        $cutoff = now()->subDays($days);

        $pendingLinkingList = Campaign::query()
            ->where('status', 'pending_linking')
            ->with(['user:id,name,email'])
            ->orderBy('created_at')
            ->limit(50)
            ->get();

        $pendingAdAccountLinkList = AdAccount::query()
            ->where('status', 'pending_link')
            ->with(['user:id,name,email'])
            ->orderBy('created_at')
            ->limit(50)
            ->get();

        $pendingTopUpsList = TopUpRequest::query()
            ->where('status', 'pending')
            ->with(['user:id,name,email'])
            ->orderBy('created_at')
            ->limit(50)
            ->get();

        $dormantUsers = User::query()
            ->role('customer')
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('last_login_at')
                    ->orWhere('last_login_at', '<', $cutoff);
            })
            ->select(['id', 'name', 'email', 'last_login_at'])
            ->limit(100)
            ->get();

        $lowBalanceWallets = Wallet::query()
            ->with(['user:id,name,email'])
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '<=', $threshold)
            ->orderBy('balance')
            ->limit(100)
            ->get();

        $campaignSummary = Campaign::query()
            ->select('status', DB::raw('count(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        return response()->json([
            'success' => true,
            'inactive_days' => $days,
            'pending_linking' => $pendingLinkingList->map(fn (Campaign $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'customer' => $c->user,
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values(),
            'pending_ad_account_linking' => $pendingAdAccountLinkList->map(fn (AdAccount $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'meta_ad_account_id' => $a->meta_ad_account_id,
                'customer' => $a->user,
                'created_at' => $a->created_at?->toIso8601String(),
            ])->values(),
            'pending_top_ups' => $pendingTopUpsList->map(fn (TopUpRequest $t) => [
                'id' => $t->id,
                'amount' => (float) $t->amount,
                'user' => $t->user,
                'proof_url' => $t->proof_path ? url('/api/accountant/top-up-requests/'.$t->id.'/proof') : null,
                'created_at' => $t->created_at?->toIso8601String(),
            ])->values(),
            'inactive_users' => $dormantUsers,
            'low_balance_users' => $lowBalanceWallets->map(fn (Wallet $w) => [
                'user_id' => $w->user_id,
                'name' => $w->user?->name,
                'email' => $w->user?->email,
                'balance' => (float) $w->balance,
            ])->values(),
            'campaigns_by_status' => $campaignSummary,
        ]);
    }
}
