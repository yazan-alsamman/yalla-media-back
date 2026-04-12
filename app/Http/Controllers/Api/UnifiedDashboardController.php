<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Task;
use App\Services\DashboardChartService;
use App\Services\Meta\StoredCampaignInsightSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Single entry for dashboard home: one request, role-specific payload.
 */
class UnifiedDashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('roles');
        $role = $user->roles->first()?->name ?? 'customer';

        if (in_array($role, ['admin', 'super_admin'], true)) {
            $json = app(AdminDashboardController::class)->index()->getData(true);

            return response()->json([
                'success' => true,
                'role' => $role,
                'data' => $json['data'] ?? [],
            ]);
        }

        if ($role === 'customer') {
            $json = app(CustomerDashboardController::class)->index($request)->getData(true);

            return response()->json([
                'success' => true,
                'role' => 'customer',
                'data' => $json['data'] ?? [],
            ]);
        }

        if ($role === 'employee') {
            $pendingReviews = Campaign::query()->where('status', 'pending_approval')->count();
            $campaignsTotal = Campaign::query()->count();
            $activeCampaigns = Campaign::query()->whereIn('status', ['active', 'approved'])->count();

            $uid = (int) $request->user()->id;
            $pendingTasks = Task::query()->where('assigned_to', $uid)->where('status', 'pending')->count();
            $inProgress = Task::query()->where('assigned_to', $uid)->where('status', 'in_progress')->count();
            $completed = Task::query()->where('assigned_to', $uid)->where('status', 'completed')->count();

            $metaStored = app(StoredCampaignInsightSummaryService::class)->summarize(7);

            return response()->json([
                'success' => true,
                'role' => 'employee',
                'data' => [
                    'pending_campaign_reviews' => $pendingReviews,
                    'campaigns_total' => $campaignsTotal,
                    'active_campaigns' => $activeCampaigns,
                    'tasks_stats' => [
                        'pending' => $pendingTasks,
                        'in_progress' => $inProgress,
                        'completed' => $completed,
                        'open' => $pendingTasks + $inProgress,
                    ],
                    'meta_stored_insights_summary' => $metaStored,
                    'spend_clicks_series' => DashboardChartService::spendClicksSeries(null, 6),
                    'campaign_status_distribution' => DashboardChartService::campaignStatusDistribution(),
                ],
            ]);
        }

        if ($role === 'accountant') {
            $widgets = app(ReportController::class)->widgets()->getData(true);
            $d = is_array($widgets['data'] ?? null) ? $widgets['data'] : [];
            $metaStored = app(StoredCampaignInsightSummaryService::class)->summarize(7);

            return response()->json([
                'success' => true,
                'role' => 'accountant',
                'data' => [
                    'kpis' => $d['kpis'] ?? [],
                    'balance_bars' => $d['balance_bars'] ?? [],
                    'user_pie' => $d['user_pie'] ?? [],
                    'meta_stored_insights_summary' => $metaStored,
                    'spend_clicks_series' => DashboardChartService::spendClicksSeries(null, 6),
                    'campaign_status_distribution' => DashboardChartService::campaignStatusDistribution(),
                ],
            ]);
        }

        $json = app(CustomerDashboardController::class)->index($request)->getData(true);

        return response()->json([
            'success' => true,
            'role' => $role,
            'data' => $json['data'] ?? [],
        ]);
    }
}
