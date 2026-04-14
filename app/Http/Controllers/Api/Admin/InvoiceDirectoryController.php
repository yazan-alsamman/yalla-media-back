<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceDirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::query()->with(['user:id,name,email']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }
        if ($request->filled('search')) {
            $s = $request->string('search');
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', '%'.$s.'%')
                    ->orWhere('title', 'like', '%'.$s.'%');
            });
        }

        $perPage = min(50, max(5, (int) $request->get('per_page', 30)));
        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $data = collect($paginator->items())->map(fn (Invoice $inv) => [
            'id' => $inv->id,
            'user_id' => $inv->user_id,
            'customer_name' => $inv->user?->name,
            'customer_email' => $inv->user?->email,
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
