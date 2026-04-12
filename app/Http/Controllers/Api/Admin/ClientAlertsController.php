<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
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

        $activeCampaigns = Campaign::query()
            ->where('status', 'active')
            ->whereNotNull('daily_budget')
            ->where('daily_budget', '>', 0)
            ->with(['user:id,name,email,customer_tier'])
            ->orderBy('id')
            ->limit(300)
            ->get();

        $userIds = $activeCampaigns->pluck('user_id')->unique()->filter()->values();
        $balances = $userIds->isEmpty()
            ? collect()
            : Wallet::query()->whereIn('user_id', $userIds->all())->pluck('balance', 'user_id');

        $campaignsAtRisk = $activeCampaigns
            ->filter(function (Campaign $camp) use ($balances): bool {
                $user = $camp->user;
                if (! $user instanceof User || ! $user->hasRole('customer')) {
                    return false;
                }
                if ($user->customer_tier === 'vvip') {
                    return false;
                }
                $bal = (float) ($balances[$camp->user_id] ?? 0);
                $daily = (float) $camp->daily_budget;

                return $daily > 0 && $bal < $daily;
            })
            ->take(100)
            ->values()
            ->map(fn (Campaign $c) => [
                'نوع' => 'حملة_رصيد_غير_كافٍ',
                'campaign_id' => $c->id,
                'اسم_الحملة' => $c->name,
                'user_id' => $c->user_id,
                'العميل' => $c->user?->name,
                'البريد' => $c->user?->email,
                'رصيد_المحفظة' => (float) ($balances[$c->user_id] ?? 0),
                'الميزانية_اليومية' => (float) $c->daily_budget,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'رصيد_صفر_أو_سالب' => $zero,
                'رصيد_منخفض' => $low,
                'عملاء_غير_نشطين' => $inactive,
                'حملات_خطر_الاستمرار' => $campaignsAtRisk,
            ],
            'meta' => [
                'عتبة_الرصيد_المنخفض' => $threshold,
                'أيام_الخمول' => $inactiveDays,
            ],
        ]);
    }
}
