<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        return response()->json([
            'success' => true,
            'data' => [
                'paid' => [
                    'amount' => (float) Invoice::query()->where('user_id', $userId)->where('status', 'paid')->sum('amount'),
                    'count' => Invoice::query()->where('user_id', $userId)->where('status', 'paid')->count(),
                ],
                'pending' => [
                    'amount' => (float) Invoice::query()->where('user_id', $userId)->where('status', 'pending')->sum('amount'),
                    'count' => Invoice::query()->where('user_id', $userId)->where('status', 'pending')->count(),
                ],
                'failed' => [
                    'amount' => (float) Invoice::query()->where('user_id', $userId)->where('status', 'failed')->sum('amount'),
                    'count' => Invoice::query()->where('user_id', $userId)->where('status', 'failed')->count(),
                ],
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(5, (int) $request->get('per_page', 20)));
        $paginator = Invoice::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('issued_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $data = collect($paginator->items())->map(fn (Invoice $inv) => [
            'id' => $inv->id,
            'invoice_number' => $inv->invoice_number,
            'amount' => (float) $inv->amount,
            'base_amount' => $inv->base_amount !== null ? (float) $inv->base_amount : null,
            'commission_amount' => $inv->commission_amount !== null ? (float) $inv->commission_amount : null,
            'currency' => $inv->currency,
            'status' => $inv->status,
            'title' => $inv->title,
            'issued_at' => $inv->issued_at?->toIso8601String(),
            'created_at' => $inv->created_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
