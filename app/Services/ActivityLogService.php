<?php

namespace App\Services;

use App\Models\ActivityLog;

class ActivityLogService
{
    public static function log(
        ?int $actorUserId,
        string $action,
        ?string $subjectType,
        ?int $subjectId,
        ?array $properties = null,
        ?string $ipAddress = null,
    ): ActivityLog {
        return ActivityLog::query()->create([
            'user_id' => $actorUserId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'properties' => $properties,
            'ip_address' => $ipAddress,
        ]);
    }
}
