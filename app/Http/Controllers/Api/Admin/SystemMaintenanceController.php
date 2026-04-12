<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\InactiveCustomerNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemMaintenanceController extends Controller
{
    public function notifyInactive(Request $request): JsonResponse
    {
        $days = max(1, (int) ($request->input('inactive_days') ?? 30));
        $result = InactiveCustomerNotifier::notifySuperAdmins($days);

        return response()->json([
            'success' => true,
            'notified_admins' => $result['notified_admins'],
            'dormant_count' => $result['dormant_count'],
        ]);
    }
}
