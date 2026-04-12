<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Services\ReceiptApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceiptManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = Receipt::query()->with(['customer:id,name,email'])->orderByDesc('created_at');
        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }
        $rows = $q->limit(100)->get()->map(fn (Receipt $r) => $this->serialize($r));

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function pending(): JsonResponse
    {
        $rows = Receipt::query()
            ->with(['customer:id,name,email'])
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn (Receipt $r) => $this->serialize($r));

        return response()->json([
            'success' => true,
            'data' => $rows,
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

    private function serialize(Receipt $r): array
    {
        $r->loadMissing('customer');

        return [
            'id' => $r->id,
            'receipt_number' => $r->receipt_number,
            'user_id' => $r->user_id,
            'user_name' => $r->customer?->name,
            'user_email' => $r->customer?->email,
            'amount' => (float) $r->amount,
            'status' => $r->status,
            'notes' => $r->notes,
            'file_path' => $r->file_path,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }
}
