<?php

namespace App\Services;

use App\Http\Controllers\Api\Customer\NotificationController;
use App\Models\UserNotification;

final class WalletLowBalanceNotifier
{
    public static function threshold(): float
    {
        return (float) config('yalla.low_balance_threshold', 15);
    }

    public static function maybeNotify(int $userId, float $balance): void
    {
        if ($balance > self::threshold()) {
            return;
        }

        $recent = UserNotification::query()
            ->where('user_id', $userId)
            ->where('type', 'low_balance')
            ->where('created_at', '>=', now()->subDay())
            ->exists();

        if ($recent) {
            return;
        }

        NotificationController::notifyUser(
            $userId,
            'low_balance',
            'رصيد المحفظة منخفض',
            sprintf(
                'رصيدك الحالي %s عند أو تحت عتبة التنبيه (%s). يُنصح بالشحن لتفادي انقطاع الحملات.',
                number_format($balance, 2),
                number_format(self::threshold(), 2)
            )
        );
    }
}
