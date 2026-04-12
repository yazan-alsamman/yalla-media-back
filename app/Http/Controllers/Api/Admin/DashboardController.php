<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DashboardChartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $startOfMonth = now()->startOfMonth();

        $totalUsers = User::query()->count();
        $activeCampaigns = Campaign::query()->whereIn('status', ['active', 'approved'])->count();
        $pendingCampaigns = Campaign::query()->where('status', 'pending_approval')->count();
        $pendingLinkingCampaigns = Campaign::query()->where('status', 'pending_linking')->count();
        $pendingTopUps = TopUpRequest::query()->where('status', 'pending')->count();

        $threshold = (float) config('yalla.low_balance_threshold', 15);
        $inactiveDays = (int) config('yalla.inactive_user_days', 30);
        $inactiveCutoff = now()->subDays($inactiveDays);

        $lowBalanceUsersCount = Wallet::query()
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '<=', $threshold)
            ->count();

        $inactiveUsersCount = User::query()
            ->role('customer')
            ->where(function ($q) use ($inactiveCutoff): void {
                $q->whereNull('last_login_at')
                    ->orWhere('last_login_at', '<', $inactiveCutoff);
            })
            ->count();

        $totalClicks = (int) CampaignInsight::query()->sum('clicks');
        $spendingThisMonth = (float) Campaign::query()
            ->where('updated_at', '>=', $startOfMonth)
            ->sum('amount_spent');
        $availableBalance = (float) Wallet::query()->sum('balance');

        $pendingReceipts = DB::table('receipts')
            ->where('status', 'pending')
            ->whereNull('deleted_at')
            ->count();

        $recentActivity = Transaction::query()
            ->with(['wallet.user:id,name'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'time' => $t->created_at->toIso8601String(),
                'action' => $t->type,
                'actor' => $t->wallet?->user?->name ?? '—',
                'amount' => $t->amount !== null ? (float) $t->amount : null,
                'description' => $t->description,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'total_users' => $totalUsers,
                'active_campaigns' => $activeCampaigns,
                'pending_campaigns' => $pendingCampaigns,
                'pending_linking_campaigns' => $pendingLinkingCampaigns,
                'pending_top_ups' => $pendingTopUps,
                'pending_receipts' => $pendingReceipts,
                'low_balance_users_count' => $lowBalanceUsersCount,
                'inactive_users_count' => $inactiveUsersCount,
                'inactive_days' => $inactiveDays,
                'low_balance_threshold' => $threshold,
                'total_clicks' => $totalClicks,
                'spending_this_month' => $spendingThisMonth,
                'available_balance' => $availableBalance,
                'total_wallet_balance' => $availableBalance,
                'recent_activity' => $recentActivity,
                'spend_clicks_series' => DashboardChartService::spendClicksSeries(null, 6),
                'campaign_status_distribution' => DashboardChartService::campaignStatusDistribution(),
            ],
        ]);
    }
}
