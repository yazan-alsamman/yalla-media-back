<?php

namespace App\Services;

use App\Http\Controllers\Api\Customer\NotificationController;
use App\Models\User;

final class InactiveCustomerNotifier
{
    /**
     * @return array{notified_admins: int, dormant_count: int}
     */
    public static function notifySuperAdmins(int $days = 30): array
    {
        $days = max(1, $days);
        $cutoff = now()->subDays($days);

        $dormant = User::query()
            ->role('customer')
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('last_login_at')
                    ->orWhere('last_login_at', '<', $cutoff);
            })
            ->select(['id', 'name', 'email'])
            ->limit(200)
            ->get();

        $admins = User::query()
            ->role('super_admin')
            ->where('status', 'active')
            ->select(['id'])
            ->get();

        if ($admins->isEmpty() || $dormant->isEmpty()) {
            return ['notified_admins' => 0, 'dormant_count' => $dormant->count()];
        }

        $title = 'Inactive customers report';
        $body = $dormant->count().' customer(s) have not logged in for '.$days.'+ days. Review Operations Pulse.';

        foreach ($admins as $a) {
            NotificationController::notifyUser((int) $a->id, 'admin_alert', $title, $body);
        }

        return ['notified_admins' => $admins->count(), 'dormant_count' => $dormant->count()];
    }
}
