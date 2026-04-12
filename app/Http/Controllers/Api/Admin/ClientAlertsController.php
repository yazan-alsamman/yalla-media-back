<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientAlertsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $threshold = (float) config('yalla.low_balance_threshold', 15);
        $inactiveDays = max(1, (int) config('yalla.inactive_user_days', 30));

        $zero = Wallet::query()
            ->with(['user:id,name,email,last_login_at,customer_tier'])
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '<=', 0)
            ->orderBy('balance')
            ->limit(100)
            ->get()
            ->map(fn (Wallet $w) => [
                'نوع' => $w->balance < 0 ? 'رصيد_سالب' : 'صفر',
                'user_id' => $w->user_id,
                'الاسم' => $w->user?->name,
                'البريد' => $w->user?->email,
                'الرصيد' => (float) $w->balance,
                'شريحة_العميل' => $w->user?->customer_tier ?? 'normal',
            ]);

        $low = Wallet::query()
            ->with(['user:id,name,email,last_login_at,customer_tier'])
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '>', 0)
            ->where('balance', '<=', $threshold)
            ->orderBy('balance')
            ->limit(100)
            ->get()
            ->map(fn (Wallet $w) => [
                'نوع' => 'منخفض',
                'user_id' => $w->user_id,
                'الاسم' => $w->user?->name,
                'البريد' => $w->user?->email,
                'الرصيد' => (float) $w->balance,
                'عتبة_التنبيه' => $threshold,
            ]);

        $inactive = User::query()
            ->role('customer')
            ->where('status', 'active')
            ->where(function ($q) use ($inactiveDays): void {
                $q->whereNull('last_login_at')
                    ->orWhere('last_login_at', '<', now()->subDays($inactiveDays));
            })
            ->orderBy('last_login_at')
            ->limit(100)
            ->get(['id', 'name', 'email', 'last_login_at', 'customer_tier'])
            ->map(fn (User $u) => [
                'نوع' => 'غير_نشط',
                'user_id' => $u->id,
                'الاسم' => $u->name,
                'البريد' => $u->email,
                'آخر_دخول' => $u->last_login_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'رصيد_صفر_أو_سالب' => $zero,
                'رصيد_منخفض' => $low,
                'عملاء_غير_نشطين' => $inactive,
            ],
            'meta' => [
                'عتبة_الرصيد_المنخفض' => $threshold,
                'أيام_الخمول' => $inactiveDays,
            ],
        ]);
    }
}
