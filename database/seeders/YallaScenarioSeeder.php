<?php

namespace Database\Seeders;

use App\Models\AdAccount;
use App\Models\Campaign;
use App\Models\CampaignInsight;
use App\Models\CampaignType;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\Task;
use App\Models\TopUpRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Wallet;
use App\Services\TaskAutomationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Full demo dataset: one staff user per role / employee_type, 20 customers covering major workflows.
 *
 * Run after RolesAndPermissionsSeeder, CampaignTypesSeeder, SystemSettingsSeeder.
 * Recommended: php artisan migrate:fresh --seed
 *
 * Logins (password: password):
 *   Staff: superadmin@yallamedia.com, admin@yallamedia.com, accountant@yallamedia.com,
 *          linking@, uploading@, accounting@, tracking@yallamedia.com
 *   Customers: customer01@demo.yalla … customer20@demo.yalla
 */
class YallaScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $typeId = CampaignType::query()->orderBy('id')->value('id');
        if (! $typeId) {
            $this->command?->error('No campaign types. Run CampaignTypesSeeder first.');

            return;
        }

        $super = $this->makeStaff('مشرف عام — تجريبي', 'superadmin@yallamedia.com', 'super_admin', null);
        $admin = $this->makeStaff('مدير العمليات', 'admin@yallamedia.com', 'admin', null);
        $accountant = $this->makeStaff('محاسب المنصة', 'accountant@yallamedia.com', 'accountant', null);
        $this->makeStaff('موظف ربط إعلانات', 'linking@yallamedia.com', 'employee', 'campaign_linking');
        $this->makeStaff('موظف محتوى ورفع', 'uploading@yallamedia.com', 'employee', 'campaign_uploading');
        $this->makeStaff('موظف عمليات محاسبة', 'accounting@yallamedia.com', 'employee', 'accounting');
        $tracking = $this->makeStaff('محلل تتبع أداء', 'tracking@yallamedia.com', 'employee', 'campaign_tracking');

        $scenarios = $this->customerSpecs();

        foreach ($scenarios as $spec) {
            $this->seedCustomer(
                $spec,
                (int) $typeId,
                $super,
                $tracking,
                $accountant
            );
        }

        UserNotification::create([
            'user_id' => $super->id,
            'type' => 'admin_alert',
            'title' => 'Demo data',
            'body' => 'Database seeded: 20 scenario customers + full staff roster.',
            'channel' => 'database',
            'is_read' => false,
        ]);

        $this->command?->info('YallaScenarioSeeder: staff + customer01..20@demo.yalla (password: password).');
    }

    private function makeStaff(string $name, string $email, string $role, ?string $employeeType): User
    {
        $u = User::query()->where('email', $email)->first();
        if ($u) {
            return $u;
        }

        $u = User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'status' => 'active',
            'phone' => '+1000000001',
            'last_login_at' => now(),
            'employee_type' => $employeeType,
        ]);
        $u->assignRole($role);
        Wallet::create([
            'user_id' => $u->id,
            'balance' => 0,
            'total_deposited' => 0,
            'total_spent' => 0,
            'currency' => 'USD',
        ]);

        return $u;
    }

    /**
     * @return list<array{n:int,name:string,status:string,last_login_days_ago:?int,balance:float,total_deposited?:float,total_spent?:float,campaign?:array{status:string,name:string,with_ad:bool,meta?:bool},top_up?:array{status:string,amount:float},receipt?:array{status:string,amount:float}}>
     */
    private function customerSpecs(): array
    {
        return [
            ['n' => 1, 'name' => 'عميل — بانتظار الربط', 'status' => 'active', 'last_login_days_ago' => 1, 'balance' => 200, 'campaign' => ['status' => 'pending_linking', 'name' => 'حملة الجمعة البيضاء', 'with_ad' => true, 'meta' => false]],
            ['n' => 2, 'name' => 'عميل — بانتظار الموافقة', 'status' => 'active', 'last_login_days_ago' => 2, 'balance' => 400, 'campaign' => ['status' => 'pending_approval', 'name' => 'جذب عملاء Q1', 'with_ad' => true, 'meta' => true]],
            ['n' => 3, 'name' => 'عميل — معتمد', 'status' => 'active', 'last_login_days_ago' => 3, 'balance' => 800, 'campaign' => ['status' => 'approved', 'name' => 'دراسة رفع التعرّف بالعلامة', 'with_ad' => true, 'meta' => true]],
            ['n' => 4, 'name' => 'عميل — مرفوض', 'status' => 'active', 'last_login_days_ago' => 4, 'balance' => 150, 'campaign' => ['status' => 'rejected', 'name' => 'إعلانات غير متوافقة', 'with_ad' => true, 'meta' => true]],
            ['n' => 5, 'name' => 'عميل — نشط', 'status' => 'active', 'last_login_days_ago' => 0, 'balance' => 1200, 'campaign' => ['status' => 'active', 'name' => 'حملة زيارات مستمرة', 'with_ad' => true, 'meta' => true]],
            ['n' => 6, 'name' => 'عميل — متوقف مؤقتاً', 'status' => 'active', 'last_login_days_ago' => 5, 'balance' => 300, 'campaign' => ['status' => 'paused', 'name' => 'توقف موسمي', 'with_ad' => true, 'meta' => true]],
            ['n' => 7, 'name' => 'عميل — مكتمل', 'status' => 'active', 'last_login_days_ago' => 10, 'balance' => 50, 'campaign' => ['status' => 'completed', 'name' => 'تخفيضات سريعة', 'with_ad' => true, 'meta' => true]],
            ['n' => 8, 'name' => 'عميل — ملغى', 'status' => 'active', 'last_login_days_ago' => 6, 'balance' => 220, 'campaign' => ['status' => 'cancelled', 'name' => 'إطلاق ملغى', 'with_ad' => true, 'meta' => true]],
            ['n' => 9, 'name' => 'عميل — مسودة فقط', 'status' => 'active', 'last_login_days_ago' => 1, 'balance' => 500, 'campaign' => ['status' => 'draft', 'name' => 'أفكار مسودة', 'with_ad' => false, 'meta' => false]],
            ['n' => 10, 'name' => 'عميل — رصيد منخفض', 'status' => 'active', 'last_login_days_ago' => 2, 'balance' => 8, 'campaign' => ['status' => 'active', 'name' => 'تشغيل بميزانية محدودة', 'with_ad' => true, 'meta' => true]],
            ['n' => 11, 'name' => 'عميل — رصيد جيد', 'status' => 'active', 'last_login_days_ago' => 0, 'balance' => 8500, 'total_deposited' => 10000, 'total_spent' => 1500, 'campaign' => ['status' => 'active', 'name' => 'حملة واسعة', 'with_ad' => true, 'meta' => true]],
            ['n' => 12, 'name' => 'عميل — شحن معلّق', 'status' => 'active', 'last_login_days_ago' => 3, 'balance' => 100, 'top_up' => ['status' => 'pending', 'amount' => 750]],
            ['n' => 13, 'name' => 'عميل — سجل شحن', 'status' => 'active', 'last_login_days_ago' => 1, 'balance' => 2100, 'top_up' => ['status' => 'approved', 'amount' => 500]],
            ['n' => 14, 'name' => 'عميل — شحن مرفوض', 'status' => 'active', 'last_login_days_ago' => 4, 'balance' => 90, 'top_up' => ['status' => 'rejected', 'amount' => 9999]],
            ['n' => 15, 'name' => 'عميل — دخول غير محدد', 'status' => 'active', 'last_login_days_ago' => null, 'balance' => 340],
            ['n' => 16, 'name' => 'عميل — غير نشط قديماً', 'status' => 'active', 'last_login_days_ago' => 90, 'balance' => 120],
            ['n' => 17, 'name' => 'عميل — موقوف', 'status' => 'suspended', 'last_login_days_ago' => 20, 'balance' => 0],
            ['n' => 18, 'name' => 'عميل — غير نشط', 'status' => 'inactive', 'last_login_days_ago' => 45, 'balance' => 60],
            ['n' => 19, 'name' => 'عميل — إيصال معلّق', 'status' => 'active', 'last_login_days_ago' => 2, 'balance' => 400, 'receipt' => ['status' => 'pending', 'amount' => 250]],
            ['n' => 20, 'name' => 'عميل — إيصال معتمد', 'status' => 'active', 'last_login_days_ago' => 0, 'balance' => 600, 'receipt' => ['status' => 'approved', 'amount' => 180]],
        ];
    }

    /**
     * @param  array{n:int,name:string,status:string,last_login_days_ago:?int,balance:float,total_deposited?:float,total_spent?:float,campaign?:array{status:string,name:string,with_ad:bool,meta?:bool},top_up?:array{status:string,amount:float},receipt?:array{status:string,amount:float}}  $spec
     */
    private function seedCustomer(
        array $spec,
        int $typeId,
        User $super,
        User $tracking,
        User $accountant
    ): void {
        $email = sprintf('customer%02d@demo.yalla', $spec['n']);

        $lastLogin = null;
        if (array_key_exists('last_login_days_ago', $spec) && $spec['last_login_days_ago'] !== null) {
            $lastLogin = now()->subDays($spec['last_login_days_ago']);
        }

        $u = User::create([
            'name' => $spec['name'],
            'email' => $email,
            'password' => 'password',
            'status' => $spec['status'],
            'phone' => '+1201555'.(1000 + $spec['n']),
            'last_login_at' => $lastLogin,
        ]);
        $u->assignRole('customer');

        $deposited = $spec['total_deposited'] ?? max($spec['balance'], 0);
        $spent = $spec['total_spent'] ?? 0;
        $wallet = Wallet::create([
            'user_id' => $u->id,
            'balance' => $spec['balance'],
            'total_deposited' => $deposited,
            'total_spent' => $spent,
            'currency' => 'USD',
        ]);

        $adAccountId = null;
        if (! empty($spec['campaign']['with_ad'])) {
            $ad = AdAccount::create([
                'user_id' => $u->id,
                'meta_ad_account_id' => 'act_seed_'.$u->id.'_'.$spec['n'],
                'name' => 'Ads — '.$spec['name'],
                'platform' => 'facebook',
                'currency' => 'USD',
                'timezone' => 'UTC',
                'status' => 'active',
            ]);
            $adAccountId = $ad->id;
        }

        if (! empty($spec['campaign'])) {
            $cSpec = $spec['campaign'];
            $metaId = ($cSpec['meta'] ?? false) ? 'meta_seed_'.$u->id : null;
            $metaLink = ($cSpec['meta'] ?? false) ? 'https://facebook.com/seed/'.$u->id : null;

            $campaign = Campaign::create([
                'user_id' => $u->id,
                'ad_account_id' => $adAccountId,
                'campaign_type_id' => $typeId,
                'meta_campaign_id' => $metaId,
                'meta_link' => $metaLink,
                'name' => $cSpec['name'],
                'description' => 'Seeded scenario #'.$spec['n'],
                'status' => $cSpec['status'],
                'budget' => 500 + $spec['n'] * 10,
                'daily_budget' => 40,
                'amount_spent' => $cSpec['status'] === 'active' ? 88 + $spec['n'] : 0,
                'start_date' => now()->subWeek()->toDateString(),
                'end_date' => now()->addMonth()->toDateString(),
                'rejection_reason' => $cSpec['status'] === 'rejected' ? 'Creative policy — resubmit with edits.' : null,
            ]);

            if ($cSpec['status'] === 'pending_linking') {
                TaskAutomationService::syncCampaignLinkingTask($campaign);
            } elseif ($cSpec['status'] === 'pending_approval') {
                TaskAutomationService::syncCampaignReviewTask($campaign);
            } elseif ($cSpec['status'] === 'approved') {
                Task::create([
                    'title' => 'Track performance: '.$campaign->name,
                    'description' => 'Historical — approval complete.',
                    'type' => 'campaign_tracking',
                    'status' => 'completed',
                    'priority' => 'low',
                    'assigned_to' => $tracking->id,
                    'campaign_id' => $campaign->id,
                    'created_by' => $super->id,
                    'due_date' => now()->addDay(),
                    'completed_at' => now()->subDay(),
                ]);
            }

            if ($cSpec['status'] === 'active' && $spec['n'] === 5 && $adAccountId) {
                for ($d = 1; $d <= 5; $d++) {
                    CampaignInsight::create([
                        'campaign_id' => $campaign->id,
                        'ad_account_id' => $adAccountId,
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
            }
        }

        if (! empty($spec['top_up'])) {
            $tu = $spec['top_up'];
            $row = TopUpRequest::create([
                'user_id' => $u->id,
                'amount' => $tu['amount'],
                'notes' => 'Seed top-up #'.$spec['n'],
                'payment_method' => 'bank_transfer',
                'proof_path' => $tu['status'] === 'pending' ? 'seed/proof/'.$spec['n'].'.pdf' : null,
                'status' => $tu['status'],
                'reject_reason' => $tu['status'] === 'rejected' ? 'Proof unreadable' : null,
            ]);
            if ($tu['status'] === 'pending') {
                TaskAutomationService::syncTopUpReviewTask($row);
            }
            if ($tu['status'] === 'approved') {
                $before = (float) $wallet->balance;
                $after = $before;
                Transaction::create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $u->id,
                    'performed_by' => $accountant->id,
                    'type' => 'deposit',
                    'amount' => $tu['amount'],
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'description' => 'Approved top-up (seed)',
                    'reference' => 'SEED-TU-'.$row->id,
                    'reference_type' => 'top_up_request',
                    'reference_id' => $row->id,
                    'source_top_up_request_id' => $row->id,
                    'status' => 'completed',
                ]);
            }
        }

        if (! empty($spec['receipt'])) {
            $r = $spec['receipt'];
            $receipt = Receipt::create([
                'user_id' => $u->id,
                'uploaded_by' => null,
                'amount' => $r['amount'],
                'receipt_number' => 'RCP-SEED-'.$spec['n'].'-'.Str::upper(Str::random(4)),
                'file_path' => 'seed/receipts/'.$spec['n'].'.pdf',
                'notes' => 'Seed receipt',
                'status' => $r['status'],
                'rejection_reason' => null,
                'approved_by' => $r['status'] === 'approved' ? $super->id : null,
                'approved_at' => $r['status'] === 'approved' ? now()->subDay() : null,
            ]);
            if ($r['status'] === 'pending') {
                TaskAutomationService::syncReceiptReviewTask($receipt);
            }
        }

        UserNotification::create([
            'user_id' => $u->id,
            'type' => 'info',
            'title' => 'Welcome to Yalla Media',
            'body' => 'Demo customer #'.$spec['n'].'. Password: password',
            'channel' => 'database',
            'is_read' => $spec['n'] % 3 === 0,
        ]);

        if ($spec['n'] === 10) {
            UserNotification::create([
                'user_id' => $u->id,
                'type' => 'low_balance',
                'title' => 'Low wallet balance',
                'body' => 'Add funds to avoid pausing active campaigns.',
                'channel' => 'database',
                'is_read' => false,
            ]);
        }

        if ($spec['n'] === 20) {
            Invoice::create([
                'user_id' => $u->id,
                'invoice_number' => 'INV-SEED-2026-'.$spec['n'],
                'amount' => 199.0,
                'currency' => 'USD',
                'status' => 'paid',
                'title' => 'Ad services — seed',
                'issued_at' => now()->subDays(3),
            ]);
        }
    }
}
