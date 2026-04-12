<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Meta\StoredCampaignInsightSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only KPIs from campaign_insights (no Meta token required).
 */
class MetaStaffInsightController extends Controller
{
    public function employeeSummary(Request $request, StoredCampaignInsightSummaryService $svc): JsonResponse
    {
        $days = (int) $request->query('days', 7);

        return response()->json([
            'success' => true,
            'data' => $svc->summarize($days),
        ]);
    }

    public function accountantSummary(Request $request, StoredCampaignInsightSummaryService $svc): JsonResponse
    {
        $days = (int) $request->query('days', 7);

        return response()->json([
            'success' => true,
            'data' => $svc->summarize($days),
        ]);
    }
}
