<?php

namespace App\Jobs;

use App\Services\InactiveCustomerNotifier;
use App\Support\YallaJobConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class NotifyInactiveCustomersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $inactiveDays;

    public function __construct(?int $inactiveDays = null)
    {
        $this->inactiveDays = $inactiveDays ?? (int) config('yalla.inactive_user_days', 30);
    }

    public function tries(): int
    {
        return YallaJobConfig::triesAndBackoff('notify_inactive_customers')[0];
    }

    public function backoff(): array
    {
        return YallaJobConfig::triesAndBackoff('notify_inactive_customers')[1];
    }

    public function handle(): void
    {
        InactiveCustomerNotifier::notifySuperAdmins($this->inactiveDays);
    }
}
