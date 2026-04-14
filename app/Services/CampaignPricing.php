<?php

namespace App\Services;

final class CampaignPricing
{
    public static function commissionRate(): float
    {
        $r = (float) config('yalla.campaign_commission_rate', 0.30);

        return max(0.0, $r);
    }

    public static function minDailyBudget(): float
    {
        return max(0.01, (float) config('yalla.campaign_min_daily_budget', 10));
    }

    /**
     * @return array{base: float, commission: float, total: float}
     */
    public static function fromBaseBudget(float $base): array
    {
        $base = round(max(0, $base), 2);
        $commission = round($base * self::commissionRate(), 2);
        $total = round($base + $commission, 2);

        return ['base' => $base, 'commission' => $commission, 'total' => $total];
    }
}
