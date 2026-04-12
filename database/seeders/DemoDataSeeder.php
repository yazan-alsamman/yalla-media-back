<?php

namespace Database\Seeders;

use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\CampaignType;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Wallet;
use App\Services\TaskAutomationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Extra fake rows for end-to-end dashboard testing (customers, wallets, ad accounts, campaigns, insights, pending receipt/credit, tasks).
 * Idempotent: skips if demo.customer.0@yallamedia.local already exists (not soft-deleted).
 * If that user was only soft-deleted, removes all demo.customer.*@yallamedia.local rows (including trashed) so the seed can run again.
 * Requires roles, campaign types, and staff users from DatabaseSeeder (or run after that).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->where('email', 'demo.customer.0@yallamedia.local')->exists()) {
            if ($this->command) {
                $this->command->info('Demo customers already present; skipping DemoDataSeeder.');
            }

            return;
        }

        // Soft-deleted users still hold the unique email in MySQL — clear any prior demo customers before insert.
        User::withTrashed()
            ->where('email', 'like', 'demo.customer.%@yallamedia.local')
            ->get()
            ->each(fn (User $u) => $u->forceDelete());

        $typeId = CampaignType::query()->orderBy('id')->value('id');
        if (! $typeId) {
            if ($this->command) {
                $this->command->warn('No campaign types found. Run CampaignTypesSeeder first.');
            }

            return;
        }

        $super = User::query()->role('super_admin')->orderBy('id')->first();
        $linking = User::query()->role('employee')->where('employee_type', 'campaign_linking')->orderBy('id')->first()
            ?? User::query()->role('employee')->orderBy('id')->first();

        $faker = fake();

        for ($i = 0; $i < 4; $i++) {
            $email = "demo.customer.{$i}@yallamedia.local";
            $u = User::create([
                'name' => $faker->name(),
                'email' => $email,
                'password' => 'password',
                'status' => 'active',
                'phone' => $faker->optional(0.6)->phoneNumber(),
            ]);
            $u->assignRole('customer');

            $balance = match ($i) {
                0 => 250.5,
                1 => 12.0,
                2 => 0.0,
                default => 500.0,
            };
            $wallet = Wallet::create([
                'user_id' => $u->id,
                'balance' => $balance,
                'total_deposited' => $balance + ($i === 2 ? 0 : 100),
                'total_spent' => $i === 2 ? 0 : 50,
                'currency' => 'USD',
            ]);

            $ad = AdAccount::create([
                'user_id' => $u->id,
                'meta_ad_account_id' => 'act_demo_'.Str::lower(Str::random(12)),
                'name' => $faker->company().' Ads',
                'platform' => 'facebook',
                'currency' => 'USD',
                'status' => 'active',
            ]);

            $pending = Campaign::create([
                'user_id' => $u->id,
                'ad_account_id' => $ad->id,
                'campaign_type_id' => $typeId,
                'name' => 'Demo pending — '.$u->name,
                'description' => 'Awaiting staff approval.',
                'status' => 'pending_approval',
                'budget' => 300,
                'daily_budget' => 20,
                'amount_spent' => 0,
                'start_date' => now()->addDay(),
                'end_date' => now()->addMonth(),
            ]);
            TaskAutomationService::syncCampaignReviewTask($pending);

            $active = Campaign::create([
                'user_id' => $u->id,
                'ad_account_id' => $ad->id,
                'campaign_type_id' => $typeId,
                'meta_campaign_id' => 'meta_demo_'.Str::lower(Str::random(10)),
                'name' => 'Demo active — '.$u->name,
                'status' => 'active',
                'budget' => 1000,
                'daily_budget' => 35,
                'amount_spent' => 120.5,
                'start_date' => now()->subWeek(),
                'end_date' => now()->addWeeks(3),
            ]);

            for ($d = 0; $d < 7; $d++) {
                CampaignInsight::create([
                    'campaign_id' => $active->id,
                    'ad_account_id' => $ad->id,
                    'date' => now()->subDays($d)->toDateString(),
                    'impressions' => random_int(5000, 25000),
                    'clicks' => random_int(80, 400),
                    'reach' => random_int(3000, 12000),
                    'spend' => random_int(500, 4500) / 100,
                    'cpc' => random_int(15, 65) / 100,
                    'cpm' => random_int(200, 400) / 100,
                    'ctr' => random_int(80, 120) / 100,
                ]);
            }

            Campaign::create([
                'user_id' => $u->id,
                'ad_account_id' => $ad->id,
                'campaign_type_id' => $typeId,
                'name' => 'Demo draft — '.$u->name,
                'status' => 'draft',
                'budget' => 150,
                'start_date' => now()->addDays(3),
            ]);

            if ($i === 0) {
                $receipt = Receipt::create([
                    'user_id' => $u->id,
                    'uploaded_by' => null,
                    'amount' => 199.99,
                    'receipt_number' => 'RCP-DEMO-'.Str::upper(Str::random(8)),
                    'file_path' => 'demo/receipts/placeholder.pdf',
                    'notes' => 'Seeded pending receipt',
                    'status' => 'pending',
                ]);
                TaskAutomationService::syncReceiptReviewTask($receipt);

                $tx = Transaction::create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $u->id,
                    'performed_by' => null,
                    'type' => 'deposit',
                    'amount' => 300,
                    'balance_before' => (float) $wallet->balance,
                    'balance_after' => (float) $wallet->balance,
                    'description' => 'Demo wallet top-up request',
                    'reference' => 'REQ-DEMO-'.Str::upper(Str::random(6)),
                    'reference_type' => 'credit_request',
                    'reference_id' => $u->id,
                    'status' => 'pending',
                ]);
                TaskAutomationService::syncCreditRequestTask($tx);

                Invoice::create([
                    'user_id' => $u->id,
                    'invoice_number' => 'INV-DEMO-'.Str::upper(Str::random(6)),
                    'amount' => 89.0,
                    'currency' => 'USD',
                    'status' => 'pending',
                    'title' => 'Demo invoice — ad prep',
                    'issued_at' => now()->subDays(2),
                ]);
            }

            UserNotification::create([
                'user_id' => $u->id,
                'type' => 'demo_seed',
                'title' => 'Demo account ready',
                'body' => 'This profile was created by DemoDataSeeder for QA.',
                'channel' => 'database',
                'is_read' => false,
            ]);
        }

        if ($linking && $super) {
            Task::create([
                'title' => 'Demo: verify Meta connection steps',
                'description' => 'Walk through the linking flow with a demo ad account.',
                'type' => 'campaign_linking',
                'status' => 'pending',
                'priority' => 'low',
                'assigned_to' => $linking->id,
                'created_by' => $super->id,
            ]);
        }

        if ($this->command) {
            $this->command->info('DemoDataSeeder: 4 demo customers, ad accounts, campaigns, insights, sample receipt/credit/invoice, manual task.');
        }
    }
}
