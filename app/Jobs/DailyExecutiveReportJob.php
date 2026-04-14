<?php

namespace App\Jobs;

use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\DailyReportSnapshot;
use App\Models\Invoice;
use App\Models\AccountRequest;
use App\Models\SubscriptionRequest;
use App\Models\Task;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Jobs\SendNotificationJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class DailyExecutiveReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ?string $reportDate = null,
    ) {}

    public static function tries(): int
    {
        return 2;
    }

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(): void
    {
        $date = $this->reportDate
            ? Carbon::parse($this->reportDate)->toDateString()
            : now()->toDateString();

        $start = Carbon::parse($date)->startOfDay();
        $end = Carbon::parse($date)->endOfDay();

        $newCustomers = User::query()
            ->role('customer')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $newCampaigns = Campaign::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $balances = [
            'إجمالي_أرصدة_العملاء' => (float) Wallet::query()
                ->whereHas('user', fn ($q) => $q->role('customer'))
                ->sum('balance'),
            'عدد_محافظ_صفر_أو_أقل' => Wallet::query()
                ->whereHas('user', fn ($q) => $q->role('customer'))
                ->where('balance', '<=', 0)
                ->count(),
        ];

        $problematic = Wallet::query()
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '<', 0)
            ->count();

        $openTasks = Task::query()
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $pendingTopUps = TopUpRequest::query()->where('status', 'pending')->count();

        $totalCustomers = User::query()->role('customer')->count();
        $totalCampaigns = Campaign::query()->count();

        $campaignsByStatus = Campaign::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status')
            ->map(fn ($n) => (int) $n)
            ->all();

        $metaDay = [
            'spend' => (float) CampaignInsight::query()->whereDate('date', $date)->sum('spend'),
            'clicks' => (int) CampaignInsight::query()->whereDate('date', $date)->sum('clicks'),
            'impressions' => (int) CampaignInsight::query()->whereDate('date', $date)->sum('impressions'),
        ];

        $lowThreshold = (float) config('yalla.low_balance_threshold', 15);
        $lowBalanceWallets = Wallet::query()
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '>', 0)
            ->where('balance', '<', $lowThreshold)
            ->count();

        $subscriptionRequestsPending = SubscriptionRequest::query()
            ->where('status', 'pending')
            ->whereNull('user_id')
            ->count();

        $accountRequestsPending = AccountRequest::query()
            ->where('status', 'pending')
            ->count();

        $adAccountsTotal = AdAccount::query()->count();
        $adAccountsPendingLink = AdAccount::query()->where('status', 'pending_link')->count();

        $invoicesUnpaid = Invoice::query()->where('status', '!=', 'paid')->count();

        $transactionsToday = Transaction::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $payload = [
            'التاريخ' => $date,
            'مستخدمون_جدد' => $newCustomers,
            'حملات_جديدة' => $newCampaigns,
            'الأرصدة' => $balances,
            'حسابات_برصيد_سالب' => $problematic,
            'مهام_غير_مكتملة' => $openTasks,
            'طلبات_شحن_معلقة' => $pendingTopUps,
            'أنشئ_في' => now()->toIso8601String(),
            'platform_summary' => [
                'total_customers' => $totalCustomers,
                'total_campaigns' => $totalCampaigns,
            ],
            'campaigns_by_status' => $campaignsByStatus,
            'meta_insights_day' => $metaDay,
            'low_balance_wallets' => $lowBalanceWallets,
            'subscription_requests_pending' => $subscriptionRequestsPending,
            'account_requests_pending' => $accountRequestsPending,
            'طلبات_إنشاء_حساب_معلقة' => $accountRequestsPending,
            'ad_accounts' => [
                'total' => $adAccountsTotal,
                'pending_link' => $adAccountsPendingLink,
            ],
            'invoices_unpaid' => $invoicesUnpaid,
            'transactions_today' => $transactionsToday,
        ];

        DailyReportSnapshot::query()->updateOrCreate(
            ['report_date' => $date],
            ['payload' => $payload]
        );

        $title = 'التقرير اليومي — '.$date;
        $body = sprintf(
            'عملاء جدد: %d | حملات جديدة: %d | إجمالي حملات: %d | مهام مفتوحة: %d | شحن معلّق: %d | طلبات إنشاء حساب معلّقة: %d',
            $newCustomers,
            $newCampaigns,
            $totalCampaigns,
            $openTasks,
            $pendingTopUps,
            $accountRequestsPending
        );

        User::query()
            ->role('super_admin')
            ->where('status', 'active')
            ->each(fn (User $u) => SendNotificationJob::dispatch(
                (int) $u->id,
                'daily_report',
                $title,
                $body
            ));
    }
}
