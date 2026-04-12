<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\DailyExecutiveReportJob;
use App\Models\DailyReportSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyReportController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $date = $request->query('date', now()->toDateString());
        $row = DailyReportSnapshot::query()->where('report_date', $date)->first();

        if (! $row) {
            DailyExecutiveReportJob::dispatchSync($date);

            $row = DailyReportSnapshot::query()->where('report_date', $date)->first();
        }

        return response()->json([
            'success' => true,
            'data' => $row?->payload ?? [],
        ]);
    }

    public function regenerate(Request $request): JsonResponse
    {
        $date = $request->input('date', now()->toDateString());
        DailyExecutiveReportJob::dispatchSync($date);
        $row = DailyReportSnapshot::query()->where('report_date', $date)->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث التقرير.',
            'data' => $row->payload,
        ]);
    }
}
