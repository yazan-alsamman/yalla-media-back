<?php

namespace App\Http\Controllers\Api\Accountant;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function wallets(): JsonResponse
    {
        $rows = Wallet::query()
            ->with(['user:id,name,email'])
            ->orderByDesc('balance')
            ->limit(200)
            ->get()
            ->map(fn (Wallet $w) => [
                'user_id' => $w->user_id,
                'name' => $w->user?->name,
                'email' => $w->user?->email,
                'balance' => (float) $w->balance,
                'currency' => $w->currency,
            ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $q = Transaction::query()->with(['user:id,name,email'])->orderByDesc('created_at');

        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }

        $rows = $q->limit(150)->get()->map(fn (Transaction $t) => [
            'id' => $t->id,
            'user_id' => $t->user_id,
            'user_name' => $t->user?->name,
            'user_email' => $t->user?->email,
            'type' => $t->type,
            'amount' => (float) $t->amount,
            'status' => $t->status,
            'description' => $t->description,
            'created_at' => $t->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function profits(): JsonResponse
    {
        $total = (float) Transaction::query()
            ->where('type', 'campaign_spend')
            ->where('status', 'completed')
            ->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => round($total, 2),
                'currency' => 'USD',
            ],
        ]);
    }
}
