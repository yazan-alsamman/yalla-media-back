<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\User;
use App\Models\Wallet;

/**
 * Customer balance health: critical (≤0 for non‑VVIP), low (below required daily cover or platform threshold).
 */
final class CustomerWalletBalanceStatus
{
    /**
     * @return array{
     *   active_campaigns_daily_total: float,
     *   required_minimum_balance: float,
     *   balance_status: 'ok'|'low'|'critical',
     *   is_balance_critical: bool,
     *   is_low_credit: bool
     * }
     */
    public static function compute(User $user, Wallet $wallet): array
    {
        $activeDaily = (float) Campaign::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereNotNull('daily_budget')
            ->where('daily_budget', '>', 0)
            ->sum('daily_budget');

        return self::computeFromDailyTotal($user, $wallet, $activeDaily);
    }

    public static function computeFromDailyTotal(User $user, Wallet $wallet, float $activeDailyTotal): array
    {
        $user->loadMissing('roles');

        $balance = (float) $wallet->balance;
        $isVvip = $user->customer_tier === 'vvip' && $user->hasRole('customer');

        $threshold = (float) config('yalla.low_balance_threshold', 15);
        $requiredMin = max($activeDailyTotal, $threshold);

        $critical = ! $isVvip && $balance <= 0;
        $low = ! $critical && ! $isVvip && $balance > 0 && $balance < $requiredMin;

        return [
            'active_campaigns_daily_total' => round($activeDailyTotal, 2),
            'required_minimum_balance' => round($requiredMin, 2),
            'balance_status' => $critical ? 'critical' : ($low ? 'low' : 'ok'),
            'is_balance_critical' => $critical,
            'is_low_credit' => $low,
        ];
    }
}
