<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionRequestAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = SubscriptionRequest::query()->orderByDesc('created_at');
        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }
        $rows = $q->limit(200)->get()->map(fn (SubscriptionRequest $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone,
            'notes' => $r->notes,
            'status' => $r->status,
            'user_id' => $r->user_id,
            'reject_reason' => $r->reject_reason,
            'created_at' => $r->created_at?->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * ربط طلب اشتراك بحساب عميل بعد إنشائه من إدارة المستخدمين.
     */
    public function linkUser(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $row = SubscriptionRequest::query()->findOrFail((int) $id);
        $user = \App\Models\User::query()->with('roles')->findOrFail($data['user_id']);
        if (! $user->hasRole('customer')) {
            return response()->json([
                'success' => false,
                'message' => 'يجب اختيار حساب عميل.',
            ], 422);
        }

        $row->update(['user_id' => $user->id]);

        ActivityLogService::log(
            (int) $request->user()->id,
            'subscription_request.linked_user',
            SubscriptionRequest::class,
            (int) $row->id,
            ['user_id' => $user->id],
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'تم ربط الطلب بالحساب.',
            'data' => ['id' => $row->id, 'user_id' => $row->user_id],
        ]);
    }

    public function reject(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $row = SubscriptionRequest::query()->findOrFail((int) $id);
        $row->update([
            'status' => 'rejected',
            'reject_reason' => $data['reason'] ?? 'مرفوض',
        ]);

        ActivityLogService::log(
            (int) $request->user()->id,
            'subscription_request.rejected',
            SubscriptionRequest::class,
            (int) $row->id,
            ['reason' => $row->reject_reason],
            $request->ip()
        );

        return response()->json(['success' => true, 'message' => 'تم رفض الطلب.']);
    }
}
