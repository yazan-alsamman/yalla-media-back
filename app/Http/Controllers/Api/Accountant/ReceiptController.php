<?php

namespace App\Http\Controllers\Api\Accountant;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Services\ReceiptApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = Receipt::query()->with(['customer:id,name,email'])->orderByDesc('created_at');
        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }
        $rows = $q->limit(100)->get()->map(fn (Receipt $r) => [
            'id' => $r->id,
            'receipt_number' => $r->receipt_number,
            'user_name' => $r->customer?->name,
            'user_email' => $r->customer?->email,
            'amount' => (float) $r->amount,
            'status' => $r->status,
            'created_at' => $r->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Accountants upload receipts via the dashboard file intake (use admin flow) or ask the customer to submit from the app.',
        ], 422);
    }

    public function show(int|string $id): JsonResponse
    {
        $r = Receipt::query()->with('customer:id,name,email')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $r->id,
                'receipt_number' => $r->receipt_number,
                'amount' => (float) $r->amount,
                'status' => $r->status,
                'notes' => $r->notes,
                'file_path' => $r->file_path,
                'user_name' => $r->customer?->name,
                'user_email' => $r->customer?->email,
            ],
        ]);
    }

    public function approve(Request $request, int|string $id): JsonResponse
    {
        ReceiptApprovalService::approve((int) $id, (int) $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Receipt approved',
            'data' => ['id' => (int) $id],
        ]);
    }

    public function reject(Request $request, int|string $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        ReceiptApprovalService::reject((int) $id, (int) $request->user()->id, $data['reason'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Receipt rejected',
            'data' => ['id' => (int) $id],
        ]);
    }
}
