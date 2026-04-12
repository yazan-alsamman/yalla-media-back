<?php

namespace App\Services\Meta;

use App\Models\AdAccount;
use App\Models\MetaConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MetaAdAccountSyncService
{
    public function __construct(
        private MetaGraphClient $graph,
        private MetaTokenResolver $tokens,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function syncFromGraph(User $user): array
    {
        $token = $this->tokens->forUser($user);
        if (! $token) {
            throw new \RuntimeException('No Meta access token. Connect your Meta account first.');
        }

        $fields = 'id,name,account_id,currency,account_status';
        $response = $this->graph->get('me/adaccounts', ['fields' => $fields, 'limit' => 200], $token);
        $items = $response['data'] ?? [];
        if (! is_array($items)) {
            $items = [];
        }

        $out = [];

        DB::transaction(function () use ($user, $items, &$out): void {
            foreach ($items as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $actId = isset($row['id']) ? (string) $row['id'] : '';
                if ($actId === '' || ! str_starts_with($actId, 'act_')) {
                    continue;
                }
                $name = isset($row['name']) ? (string) $row['name'] : $actId;
                $currency = isset($row['currency']) ? strtoupper((string) $row['currency']) : 'USD';
                $acctStatus = isset($row['account_status']) ? (string) $row['account_status'] : null;

                $account = AdAccount::query()->updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'meta_ad_account_id' => $actId,
                    ],
                    [
                        'name' => $name,
                        'currency' => $currency,
                        'account_status' => $acctStatus,
                        'platform' => 'facebook',
                        'status' => 'active',
                        'last_synced_at' => now(),
                    ],
                );

                $out[] = [
                    'id' => $account->id,
                    'meta_ad_account_id' => $account->meta_ad_account_id,
                    'name' => $account->name,
                    'currency' => $account->currency,
                    'account_status' => $account->account_status,
                    'last_synced_at' => $account->last_synced_at?->toIso8601String(),
                ];
            }

            MetaConnection::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'last_ad_accounts_sync_at' => now(),
                    'last_error' => null,
                ],
            );
        });

        return $out;
    }
}
