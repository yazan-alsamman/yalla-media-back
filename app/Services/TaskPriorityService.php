<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;

class TaskPriorityService
{
    /** @return 'low'|'medium'|'high'|'urgent' */
    public static function priorityForCustomerTier(?string $tier): string
    {
        return match ($tier) {
            'vvip' => 'urgent',
            'vip' => 'medium',
            default => 'low',
        };
    }

    public static function applyDefaultPriorityForUser(Task $task, ?User $customer): void
    {
        if ($task->priority_source === 'manual' && $task->priority_locked_at) {
            return;
        }
        if (! $customer || ! $customer->hasRole('customer')) {
            return;
        }
        $task->priority = self::priorityForCustomerTier($customer->customer_tier);
        $task->priority_source = 'tier';
        $task->priority_set_by = null;
        $task->priority_locked_at = null;
    }
}
