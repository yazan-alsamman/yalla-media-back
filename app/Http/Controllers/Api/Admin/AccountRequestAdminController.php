<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Services\ActivityLogService;
use App\Services\TaskAutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountRequestAdminController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->hasRole('super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Only super administrators can register manual account requests.',
            ], 403);
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:64'],
        ]);

        $row = AccountRequest::query()->create([
            'full_name' => trim($data['full_name']),
            'whatsapp' => trim($data['whatsapp']),
            'source' => 'dashboard',
            'status' => 'pending',
            'created_by_user_id' => $request->user()->id,
        ]);

        TaskAutomationService::syncAccountRequestTask($row);

        ActivityLogService::log(
            (int) $request->user()->id,
            'account_request.created_dashboard',
            AccountRequest::class,
            (int) $row->id,
            ['whatsapp' => $row->whatsapp],
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الطلب. سيظهر للمدير لإنشاء الحساب.',
            'data' => [
                'id' => $row->id,
                'status' => $row->status,
            ],
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $q = AccountRequest::query()
            ->with(['createdBy:id,name'])
            ->orderByDesc('created_at');
        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }
        $rows = $q->limit(200)->get()->map(fn (AccountRequest $r) => [
            'id' => $r->id,
            'full_name' => $r->full_name,
            'whatsapp' => $r->whatsapp,
            'source' => $r->source ?? 'app',
            'created_by_name' => $r->createdBy?->name,
            'status' => $r->status,
            'user_id' => $r->user_id,
            'reject_reason' => $r->reject_reason,
            'created_at' => $r->created_at?->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function accept(Request $request, int|string $id): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'فقط دور المدير يمكنه قبول الطلب وإنشاء حساب العميل.',
            ], 403);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $row = AccountRequest::query()->findOrFail((int) $id);
        if ($row->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'الطلب ليس قيد الانتظار.',
            ], 422);
        }

        $user = User::create([
            'name' => $row->full_name,
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $row->whatsapp,
            'status' => 'active',
        ]);
        $user->assignRole('customer');

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'currency' => 'USD',
            ]
        );

        $row->update([
            'status' => 'accepted',
            'user_id' => $user->id,
            'reject_reason' => null,
        ]);

        TaskAutomationService::completeAccountRequestTasks((int) $row->id);

        ActivityLogService::log(
            (int) $request->user()->id,
            'account_request.accepted',
            AccountRequest::class,
            (int) $row->id,
            ['user_id' => $user->id],
            $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء حساب العميل.',
            'data' => [
                'id' => $row->id,
                'user_id' => $user->id,
            ],
        ]);
    }

    public function reject(Request $request, int|string $id): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'فقط دور المدير يمكنه رفض طلب إنشاء الحساب.',
            ], 403);
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $row = AccountRequest::query()->findOrFail((int) $id);
        if ($row->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'الطلب ليس قيد الانتظار.',
            ], 422);
        }

        $row->update([
            'status' => 'rejected',
            'reject_reason' => $data['reason'] ?? 'مرفوض',
        ]);

        TaskAutomationService::cancelAccountRequestTasks((int) $row->id, $row->reject_reason);

        ActivityLogService::log(
            (int) $request->user()->id,
            'account_request.rejected',
            AccountRequest::class,
            (int) $row->id,
            ['reason' => $row->reject_reason],
            $request->ip()
        );

        return response()->json(['success' => true, 'message' => 'تم رفض الطلب.']);
    }
}
