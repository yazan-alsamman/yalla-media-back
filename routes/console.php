<?php

use App\Jobs\CheckLowBalancesJob;
use App\Services\CampaignWalletDailySpendService;
use App\Jobs\DailyExecutiveReportJob;
use App\Jobs\MonitorOverdueTasksJob;
use App\Jobs\NotifyInactiveCustomersJob;
use App\Jobs\RefreshMetaTokenJob;
use App\Jobs\SyncAllCampaignsJob;
use App\Models\MetaConnection;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes / Scheduler
|--------------------------------------------------------------------------
*/

$syncMins = max(1, (int) config('yalla.campaign_insights_sync_minutes', 15));
$metaQueue = (string) config('yalla.meta_sync_queue', 'meta-sync');

Schedule::job(new SyncAllCampaignsJob, $metaQueue)
    ->cron('*/'.$syncMins.' * * * *')
    ->withoutOverlapping()
    ->onOneServer();

// Check for low balances every hour
Schedule::job(new CheckLowBalancesJob)
    ->hourly()
    ->withoutOverlapping();

Schedule::call(function (): void {
    CampaignWalletDailySpendService::runForDate(now()->startOfDay());
})
    ->dailyAt('00:40')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::job(new DailyExecutiveReportJob)
    ->dailyAt('06:15')
    ->withoutOverlapping();

Schedule::job(new MonitorOverdueTasksJob)
    ->hourly()
    ->withoutOverlapping();

Schedule::call(function (): void {
    NotifyInactiveCustomersJob::dispatch();
})->dailyAt('07:30')->withoutOverlapping();

$metaTokenWarnDays = max(1, (int) config('yalla.meta_token_refresh_warn_days', 7));

Schedule::call(function () use ($metaTokenWarnDays): void {
    MetaConnection::query()
        ->whereNotNull('token_expires_at')
        ->where('token_expires_at', '<', now()->addDays($metaTokenWarnDays))
        ->where('token_expires_at', '>', now())
        ->each(fn (MetaConnection $c) => RefreshMetaTokenJob::dispatch($c));
})->weekly()->sundays()->at('03:00');

$idleHrs = max(1, (int) config('yalla.employee_session_idle_hours', 2));

Schedule::call(function () use ($idleHrs): void {
    \App\Models\EmployeeLog::where('action', 'login')
        ->whereNull('logged_out_at')
        ->where('updated_at', '<', now()->subHours($idleHrs))
        ->each(function ($log) {
            $log->update([
                'logged_out_at' => $log->updated_at, // use last ping time
                'session_duration_minutes' => $log->logged_in_at->diffInMinutes($log->updated_at),
            ]);
        });
})->hourly();
