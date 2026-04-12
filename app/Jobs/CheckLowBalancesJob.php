<?php

namespace App\Jobs;

use App\Models\Wallet;
use App\Services\WalletLowBalanceNotifier;
use App\Support\YallaJobConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckLowBalancesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function tries(): int
    {
        return YallaJobConfig::triesAndBackoff('check_low_balances')[0];
    }

    public function backoff(): array
    {
        return YallaJobConfig::triesAndBackoff('check_low_balances')[1];
    }

    public function handle(): void
    {
        Wallet::query()
            ->whereHas('user', fn ($q) => $q->role('customer'))
            ->where('balance', '<=', WalletLowBalanceNotifier::threshold())
            ->orderBy('id')
            ->chunkById(100, function ($wallets): void {
                foreach ($wallets as $wallet) {
                    WalletLowBalanceNotifier::maybeNotify((int) $wallet->user_id, (float) $wallet->balance);
                }
            });
    }
}
