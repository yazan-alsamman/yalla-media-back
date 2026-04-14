<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Models\Campaign;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class CampaignPrepaidBillingService
{
    /**
     * On activation: charge only the platform commission from the wallet.
     * Campaign media spend is handled separately (daily_budget deductions + Meta insights).
     *
     * @throws InsufficientBalanceException
     * @throws Throwable
     */
    public static function chargeOnActivation(Campaign $campaign, int $actorUserId): void
    {
        if ($campaign->commission_collected_at !== null) {
            return;
        }

        if ($campaign->commission_amount === null) {
            return;
        }

        $commission = (float) $campaign->commission_amount;
        if ($commission <= 0) {
            return;
        }

        DB::transaction(function () use ($campaign, $actorUserId, $commission): void {
            $fresh = Campaign::query()->whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if ($fresh->commission_collected_at !== null) {
                return;
            }

            $user = User::query()->whereKey($fresh->user_id)->lockForUpdate()->firstOrFail();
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

            if (! $isVvip && $balance < $commission) {
                throw new InsufficientBalanceException(
                    'الرصيد غير كافٍ لتفعيل الحملة. مطلوب خصم عمولة المنصة: '.$commission.' USD.'
                );
            }

            $charge = $isVvip ? $commission : min($commission, $balance);
            if ($charge < $commission) {
                throw new InsufficientBalanceException(
                    'الرصيد غير كافٍ لتفعيل الحملة. مطلوب خصم عمولة المنصة: '.$commission.' USD.'
                );
            }

            $newBalance = $balance - $charge;
            if (! $isVvip) {
                WalletBalanceGuard::assertAllowedBalanceAfterDebit($user, $newBalance);
            }

            $wallet->balance = $newBalance;
            $wallet->total_spent = (float) $wallet->total_spent + $charge;
            $wallet->save();

            $ref = 'CAMP-COMM-'.$fresh->id.'-'.Str::upper(Str::random(8));

            Transaction::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'performed_by' => $actorUserId,
                'type' => 'campaign_spend',
                'amount' => $charge,
                'balance_before' => $balance,
                'balance_after' => $newBalance,
                'description' => 'عمولة منصة — تفعيل حملة «'.$fresh->name.'»',
                'reference' => $ref,
                'reference_type' => 'campaign',
                'reference_id' => $fresh->id,
                'status' => 'completed',
            ]);

            $invNo = 'INV-COMM-'.$fresh->id.'-'.date('Ymd').'-'.Str::upper(Str::random(4));
            Invoice::query()->create([
                'user_id' => $user->id,
                'invoice_number' => $invNo,
                'amount' => $charge,
                'base_amount' => 0,
                'commission_amount' => $charge,
                'currency' => 'USD',
                'status' => 'paid',
                'title' => 'عمولة منصة — '.$fresh->name,
                'notes' => 'Platform fee on activation only. Media spend billed via daily budget / Meta.',
                'issued_at' => now(),
            ]);

            $fresh->commission_collected_at = now();
            $fresh->save();
        });

        $campaign->refresh();
    }
}
