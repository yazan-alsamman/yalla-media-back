<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionRequest;
use App\Services\ActivityLogService;
use App\Services\WorkflowEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionRequestController extends Controller
{
    /**
     * طلب اشتراك جديد (عام) — يبدأ سير عمل المراجعة ويُنشئ مهمة للمشرف.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $row = SubscriptionRequest::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        WorkflowEngine::startSubscriptionWorkflow($row);

        ActivityLogService::log(
            null,
            'subscription_request.created',
            SubscriptionRequest::class,
            (int) $row->id,
            ['email' => $row->email],
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'تم استلام طلب الاشتراك. سيتواصل معك فريقنا قريباً.',
            'data' => [
                'id' => $row->id,
                'email' => $row->email,
                'status' => $row->status,
            ],
        ], 201);
    }
}
