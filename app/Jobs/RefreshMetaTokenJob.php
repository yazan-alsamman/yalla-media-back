<?php

namespace App\Jobs;

use App\Models\MetaConnection;
use App\Services\Meta\MetaOAuthService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RefreshMetaTokenJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public MetaConnection $connection) {}

    public function handle(MetaOAuthService $oauth): void
    {
        try {
            $refreshed = $oauth->refreshLongLivedToken($this->connection->access_token);
            $expiresIn = $refreshed['expires_in'] ?? null;
            $expires = is_int($expiresIn) && $expiresIn > 0
                ? now()->addSeconds($expiresIn)
                : now()->addDays(55);

            $this->connection->update([
                'access_token' => $refreshed['access_token'],
                'token_expires_at' => $expires,
                'last_error' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('meta.token.refresh_failed', [
                'user_id' => $this->connection->user_id,
                'message' => $e->getMessage(),
            ]);
            $this->connection->update([
                'last_error' => 'Token refresh failed: '.$e->getMessage(),
            ]);
        }
    }
}
