<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Services\TaskAutomationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerReceiptController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,webp'],
        ]);

        $user = $request->user();
        $path = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('receipts/customers', 'public');
        }

        $receipt = Receipt::query()->create([
            'user_id' => $user->id,
            'uploaded_by' => null,
            'amount' => $data['amount'],
            'receipt_number' => 'RCP-'.Str::upper(Str::random(10)),
            'file_path' => $path ?? '',
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
        ]);

        $receipt->load('customer');
        TaskAutomationService::syncReceiptReviewTask($receipt);

        return response()->json([
            'success' => true,
            'message' => 'Receipt submitted for review.',
            'data' => [
                'id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'status' => $receipt->status,
            ],
        ], 201);
    }

    public function mine(Request $request): JsonResponse
    {
        $rows = Receipt::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Receipt $r) => [
                'id' => $r->id,
                'receipt_number' => $r->receipt_number,
                'amount' => (float) $r->amount,
                'status' => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }
}
