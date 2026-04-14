<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\CustomerWalletBalanceStatus;
use App\Services\DashboardChartService;
use App\Services\WalletLowBalanceNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $activeCampaigns = Campaign::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['active', 'approved'])
            ->count();

        $pendingCampaigns = Campaign::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['draft', 'pending_approval', 'pending_linking'])
            ->count();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $userId],
            [
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'currency' => 'USD',
            ]
        );

        $pendingBalance = Transaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('status', 'pending')
            ->where('type', 'deposit')
            ->sum('amount');

        $pendingTopUpRequests = TopUpRequest::query()
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->sum('amount');

        $startOfMonth = Carbon::now()->startOfMonth();
        $spendingThisMonth = Campaign::query()
            ->where('user_id', $userId)
            ->where('updated_at', '>=', $startOfMonth)
            ->sum('amount_spent');

        $linkedAccounts = AdAccount::query()->where('user_id', $userId)->count();

        $totalClicks = CampaignInsight::query()
            ->whereHas('campaign', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->sum('clicks');

        WalletLowBalanceNotifier::maybeNotify((int) $userId, (float) $wallet->balance);

        $user = $request->user();
        $health = CustomerWalletBalanceStatus::compute($user, $wallet);

        return response()->json([
            'success' => true,
            'data' => [
                'active_campaigns' => $activeCampaigns,
                'pending_campaigns' => $pendingCampaigns,
                'wallet_balance' => (float) $wallet->balance,
                'pending_balance' => (float) $pendingBalance + (float) $pendingTopUpRequests,
                'spending_this_month' => (float) $spendingThisMonth,
                'monthly_spend' => (float) $spendingThisMonth,
                'linked_accounts' => $linkedAccounts,
                'total_clicks' => (int) $totalClicks,
                'spend_clicks_series' => DashboardChartService::spendClicksSeries($userId, 6),
                'campaign_status_distribution' => DashboardChartService::campaignStatusDistributionForUser($userId),
                'active_campaigns_daily_total' => $health['active_campaigns_daily_total'],
                'required_minimum_balance' => $health['required_minimum_balance'],
                'balance_status' => $health['balance_status'],
                'is_balance_critical' => $health['is_balance_critical'],
                'is_low_credit' => $health['is_low_credit'],
            ],
        ]);
    }
}
