<?php

namespace App\Services;

use App\Jobs\SendNotificationJob;
use App\Models\Campaign;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CampaignWalletDailySpendService
{
    /**
     * Charge daily_budget from customer wallets for active campaigns (once per campaign per calendar day).
     * VVIP customers may go negative; others pay up to available balance and the campaign is paused if it cannot afford the full daily amount.
     */
    public static function runForDate(CarbonInterface $day): int
    {
        $dateStr = $day->toDateString();

        $campaigns = Campaign::query()
            ->where('status', 'active')
            ->whereNotNull('daily_budget')
            ->where('daily_budget', '>', 0)
            ->where(function ($q) use ($day): void {
                $q->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', $day);
            })
            ->where(function ($q) use ($day): void {
                $q->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $day);
            })
            ->with(['user.roles'])
            ->orderBy('id')
            ->get();

        $charged = 0;

        foreach ($campaigns as $campaign) {
            if (self::processCampaign($campaign, $dateStr)) {
                $charged++;
            }
        }

        return $charged;
    }

    private static function daysUntilCampaignEnd(Campaign $campaign, CarbonInterface $onDay): ?int
    {
        $end = $campaign->end_date;
        if (! $end instanceof CarbonInterface) {
            return null;
        }
        $endDay = $end->copy()->startOfDay();
        $d = $onDay->copy()->startOfDay();
        if ($endDay->lt($d)) {
            return 0;
        }

        return (int) $d->diffInDays($endDay);
    }

    /**
     * Proactive warning when the wallet cannot cover the next daily charge near campaign end (non-VVIP).
     */
    private static function maybeWarnInsufficientContinuation(Campaign $campaign, User $user, float $balance, float $daily, string $dateStr): void
    {
        $isVvip = $user->customer_tier === 'vvip' && $user->hasRole('customer');
        if ($isVvip || $daily <= 0 || $balance >= $daily) {
            return;
        }
        $onDay = Carbon::parse($dateStr)->startOfDay();
        $daysLeft = self::daysUntilCampaignEnd($campaign, $onDay);
        if ($daysLeft === null || $daysLeft > 1) {
            return;
        }
        $cacheKey = 'campaign_balance_warn:'.$campaign->id;
        if (Cache::has($cacheKey)) {
            return;
        }
        Cache::put($cacheKey, true, now()->addHours(24));
        SendNotificationJob::dispatch(
            (int) $campaign->user_id,
            'campaign_balance',
            'الرصيد غير كافي لاستمرار الحملة',
            'رصيد محفظتك لا يكفي لميزانية اليوم الكاملة لحملة «'.$campaign->name.'». يرجى الشحن لتفادي توقف الحملة.'
        );
    }

    private static function processCampaign(Campaign $campaign, string $dateStr): bool
    {
        $ref = sprintf('CAMP-DAILY-%d-%s', $campaign->id, $dateStr);

        return (bool) DB::transaction(function () use ($campaign, $ref, $dateStr): bool {
            if (Transaction::query()->where('reference', $ref)->exists()) {
                return false;
            }

            $user = $campaign->user;
            if (! $user instanceof User) {
                return false;
            }

            $daily = (float) $campaign->daily_budget;
            if ($daily <= 0) {
                return false;
            }

            $wallet = Wallet::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'currency' => 'USD',
                ]
            );

            $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            $balance = (float) $wallet->balance;

            $isVvip = $user->customer_tier === 'vvip' && $user->hasRole('customer');

            if (! $isVvip) {
                self::maybeWarnInsufficientContinuation($campaign, $user, $balance, $daily, $dateStr);
            }

            if ($isVvip) {
                $charge = $daily;
            } else {
                $charge = min($daily, $balance);
                if ($charge < $daily) {
                    $campaign->status = 'paused';
                    $campaign->save();

                    SendNotificationJob::dispatch(
                        (int) $campaign->user_id,
                        'billing',
                        'الرصيد غير كافي لاستمرار الحملة',
                        'تعذّر خصم الميزانية اليومية الكاملة لحملة «'.$campaign->name.'». تم إيقاف الحملة مؤقتاً حتى يتم الشحن.'
                    );
                }
                if ($charge <= 0) {
                    return false;
                }
            }

            $newBalance = $balance - $charge;

            if (! $isVvip) {
                WalletBalanceGuard::assertAllowedBalanceAfterDebit($user, $newBalance);
            }

            $wallet->balance = $newBalance;
            $wallet->total_spent = (float) $wallet->total_spent + $charge;
            $wallet->save();

            Transaction::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'performed_by' => null,
                'type' => 'campaign_spend',
                'amount' => $charge,
                'balance_before' => $balance,
                'balance_after' => $newBalance,
                'description' => 'Daily campaign spend — '.$campaign->name.' ('.$dateStr.')',
                'reference' => $ref,
                'reference_type' => 'campaign',
                'reference_id' => $campaign->id,
                'status' => 'completed',
            ]);

            $campaign->amount_spent = (float) ($campaign->amount_spent ?? 0) + $charge;
            $campaign->save();

            return true;
        });
    }
}
