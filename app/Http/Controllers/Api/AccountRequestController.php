<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountRequest;
use App\Services\ActivityLogService;
use App\Services\TaskAutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:64'],
        ]);

        $row = AccountRequest::query()->create([
            'full_name' => trim($data['full_name']),
            'whatsapp' => trim($data['whatsapp']),
            'source' => 'app',
            'status' => 'pending',
        ]);

        TaskAutomationService::syncAccountRequestTask($row);

        ActivityLogService::log(
            null,
            'account_request.created',
            AccountRequest::class,
            (int) $row->id,
            ['whatsapp' => $row->whatsapp],
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'تم استلام طلب إنشاء الحساب. سيتواصل معك فريقنا بعد المراجعة.',
            'data' => [
                'id' => $row->id,
                'status' => $row->status,
            ],
        ], 201);
    }
}
