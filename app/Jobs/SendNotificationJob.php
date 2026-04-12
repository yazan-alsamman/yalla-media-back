<?php

namespace App\Jobs;

use App\Models\UserNotification;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Runs synchronously on dispatch (no ShouldQueue) so database notifications work on
 * shared hosting without a queue worker or `jobs` table.
 */
class SendNotificationJob
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $userId,
        public string $type,
        public string $title,
        public string $body,
        public ?array $payload = null,
    ) {}

    public function handle(): void
    {
        UserNotification::query()->create([
            'id' => (string) Str::uuid(),
            'user_id' => $this->userId,
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->payload,
            'channel' => 'database',
            'is_read' => false,
        ]);
    }
}
