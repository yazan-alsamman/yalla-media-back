<?php

namespace App\Support;

final class YallaJobConfig
{
    /**
     * @return array{0: int, 1: array<int, int>}
     */
    public static function triesAndBackoff(string $key): array
    {
        $cfg = config('yalla.jobs.'.$key, []);
        $tries = max(1, (int) ($cfg['tries'] ?? 3));
        $backoff = $cfg['backoff_seconds'] ?? [60, 300, 900];
        if (! is_array($backoff) || $backoff === []) {
            $backoff = [60, 300, 900];
        }

        return [$tries, array_values(array_map('intval', $backoff))];
    }
}
