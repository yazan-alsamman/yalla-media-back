<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Dispatched when another job exhausts retries — notifies admins (database channel, synchronous write).
 */
class NotifyJobPermanentlyFailedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $failedJobName,
        public string $summary,
        public ?string $connection = null,
        public ?string $queue = null,
    ) {}

    public function handle(): void
    {
        $admins = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super_admin']))
            ->orderBy('id')
            ->get(['id']);

        $body = $this->summary;
        if ($this->queue) {
            $body .= ' · queue='.$this->queue;
        }

        foreach ($admins as $admin) {
            UserNotification::query()->create([
                'id' => (string) Str::uuid(),
                'user_id' => (int) $admin->id,
                'type' => 'system_error',
                'title' => 'Background job failed: '.$this->failedJobName,
                'body' => $body,
                'data' => [
                    'connection' => $this->connection,
                    'queue' => $this->queue,
                ],
                'channel' => 'database',
                'is_read' => false,
            ]);
        }
    }
}
