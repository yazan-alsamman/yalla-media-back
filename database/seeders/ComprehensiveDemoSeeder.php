<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\DailyReportSnapshot;
use App\Models\EmployeeLog;
use App\Models\MetaConnection;
use App\Models\SubscriptionRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Services\WorkflowEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Extra demo rows for CRM / workflows / reports / integrations not fully covered by YallaScenarioSeeder.
 *
 * Run after YallaScenarioSeeder (and optionally DemoDataSeeder).
 * Safe to re-run: uses idempotent checks (emails / snapshot dates).
 */
class ComprehensiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        $super = User::query()->role('super_admin')->orderBy('id')->first();
        if (! $super) {
            $this->command?->error('ComprehensiveDemoSeeder: no super_admin user. Run YallaScenarioSeeder first.');

            return;
        }

        $this->seedCustomerTiersAndWalletEdgeCases();
        $this->seedSubscriptionRequests($super->id);
        $this->seedDailyReportSnapshots();
        $this->seedActivityLogs($super);
        $this->seedEmployeeLogs();
        $this->seedMetaConnections();

        $this->command?->info('ComprehensiveDemoSeeder: tiers, subscription workflows, daily reports, activity, employee logs, Meta demo.');
    }

    private function seedCustomerTiersAndWalletEdgeCases(): void
    {
        $map = [
            'customer01@demo.yalla' => 'standard',
            'customer02@demo.yalla' => 'standard',
            'customer03@demo.yalla' => 'standard',
            'customer10@demo.yalla' => 'vvip',
            'customer11@demo.yalla' => 'vvip',
        ];

        foreach ($map as $email => $tier) {
            $u = User::query()->where('email', $email)->first();
            if ($u) {
                $u->update(['customer_tier' => $tier]);
            }
        }

        // VVIP negative balance (dashboard / wallet guard demos)
        $jamal = User::query()->where('email', 'customer10@demo.yalla')->first();
        if ($jamal?->wallet) {
            $jamal->wallet->update([
                'balance' => -18.5,
                'total_spent' => (float) $jamal->wallet->total_spent + 26.5,
            ]);
        }
    }

    private function seedSubscriptionRequests(int $superAdminId): void
    {
        $def = WorkflowDefinition::query()->where('key', WorkflowEngine::DEFINITION_KEY_SUBSCRIPTION)->first();
        if (! $def) {
            $this->command?->warn('ComprehensiveDemoSeeder: no client_onboarding workflow — skip subscription seeds.');

            return;
        }

        $customer03 = User::query()->where('email', 'customer03@demo.yalla')->first();

        // 1) Pending — first stage only (intake task open)
        if (! SubscriptionRequest::query()->where('email', 'demo.sub.intake@yallamedia.local')->exists()) {
            $sr = SubscriptionRequest::query()->create([
                'name' => 'طلب تجريبي — مرحلة الاستقبال',
                'email' => 'demo.sub.intake@yallamedia.local',
                'phone' => '+966500000001',
                'notes' => 'بيانات تجريبية: في انتظار مراجعة المشرف.',
                'status' => 'pending',
            ]);
            WorkflowEngine::startSubscriptionWorkflow($sr);
        }

        // 2) In progress — second stage (account provisioning task open)
        if (! SubscriptionRequest::query()->where('email', 'demo.sub.provision@yallamedia.local')->exists()) {
            $sr = SubscriptionRequest::query()->create([
                'name' => 'طلب تجريبي — التجهيز',
                'email' => 'demo.sub.provision@yallamedia.local',
                'phone' => '+966500000002',
                'notes' => 'أُكملت مرحلة الاستقبال؛ حساب العميل قيد الإنشاء.',
                'status' => 'pending',
            ]);
            WorkflowEngine::startSubscriptionWorkflow($sr);
            $t1 = Task::query()
                ->where('subscription_request_id', $sr->id)
                ->where('type', 'subscription_intake')
                ->orderBy('id')
                ->first();
            if ($t1) {
                $t1->update([
                    'status' => 'completed',
                    'completed_at' => now()->subHours(2),
                ]);
                WorkflowEngine::onTaskCompleted($t1, $superAdminId);
            }
        }

        // 3) Converted — workflow completed with linked customer
        if ($customer03 && ! SubscriptionRequest::query()->where('email', 'demo.sub.converted@yallamedia.local')->exists()) {
            $sr = SubscriptionRequest::query()->create([
                'name' => 'طلب تجريبي — مكتمل',
                'email' => 'demo.sub.converted@yallamedia.local',
                'phone' => '+966500000003',
                'notes' => 'تم الربط بالعميل customer03@demo.yalla',
                'status' => 'pending',
            ]);
            WorkflowEngine::startSubscriptionWorkflow($sr);
            $t1 = Task::query()
                ->where('subscription_request_id', $sr->id)
                ->where('type', 'subscription_intake')
                ->orderBy('id')
                ->first();
            if ($t1) {
                $t1->update(['status' => 'completed', 'completed_at' => now()->subDay()]);
                WorkflowEngine::onTaskCompleted($t1, $superAdminId);
            }
            $sr->refresh();
            $sr->update(['user_id' => $customer03->id]);
            $t2 = Task::query()
                ->where('subscription_request_id', $sr->id)
                ->where('type', 'account_provisioning')
                ->whereIn('status', ['pending', 'in_progress'])
                ->orderByDesc('id')
                ->first();
            if ($t2) {
                $t2->update(['status' => 'completed', 'completed_at' => now()->subHours(4)]);
                WorkflowEngine::onTaskCompleted($t2, $superAdminId);
            }
        }

        // 4) Rejected (no workflow — mirrors admin reject without tasks)
        if (! SubscriptionRequest::query()->where('email', 'demo.sub.rejected@yallamedia.local')->exists()) {
            SubscriptionRequest::query()->create([
                'name' => 'طلب مرفوض تجريبي',
                'email' => 'demo.sub.rejected@yallamedia.local',
                'phone' => '+966500000004',
                'notes' => 'بيانات ناقصة',
                'status' => 'rejected',
                'reject_reason' => 'لم يتم استيفاء متطلبات التسجيل.',
            ]);
        }
    }

    private function seedDailyReportSnapshots(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $date = now()->subDays($i)->toDateString();
            if (DailyReportSnapshot::query()->where('report_date', $date)->exists()) {
                continue;
            }

            $d = Carbon::parse($date);
            DailyReportSnapshot::query()->create([
                'report_date' => $date,
                'payload' => [
                    'التاريخ' => $date,
                    'مستخدمون_جدد' => max(0, 3 - $i),
                    'حملات_جديدة' => max(0, 5 - $i),
                    'الأرصدة' => [
                        'إجمالي_أرصدة_العملاء' => round(45000 - ($i * 1200), 2),
                        'عدد_محافظ_صفر_أو_أقل' => 1 + ($i % 3),
                    ],
                    'حسابات_برصيد_سالب' => $i === 0 ? 1 : 0,
                    'مهام_غير_مكتملة' => 4 + $i,
                    'طلبات_شحن_معلقة' => 2,
                    'طلبات_اشتراك_معلقة' => 2,
                    'أنشئ_في' => $d->endOfDay()->toIso8601String(),
                    'ملاحظة' => 'لقطة تجريبية للوحة التحكم — يمكن إعادة توليدها من المهمة اليومية.',
                ],
            ]);
        }
    }

    private function seedActivityLogs(User $super): void
    {
        if (ActivityLog::query()->where('action', 'demo.comprehensive_seed')->exists()) {
            return;
        }

        $intakeSrId = SubscriptionRequest::query()->where('email', 'demo.sub.intake@yallamedia.local')->value('id');

        $samples = [
            ['action' => 'demo.comprehensive_seed', 'subject_type' => null, 'subject_id' => null, 'properties' => ['msg' => 'ComprehensiveDemoSeeder applied']],
            ['action' => 'subscription_request.created', 'subject_type' => SubscriptionRequest::class, 'subject_id' => $intakeSrId, 'properties' => ['email' => 'demo.sub.intake@yallamedia.local']],
            ['action' => 'campaign.viewed', 'subject_type' => null, 'subject_id' => null, 'properties' => ['source' => 'dashboard']],
        ];

        foreach ($samples as $row) {
            if ($row['subject_type'] === SubscriptionRequest::class && empty($row['subject_id'])) {
                continue;
            }
            ActivityLog::query()->create([
                'user_id' => $super->id,
                'action' => $row['action'],
                'subject_type' => $row['subject_type'],
                'subject_id' => $row['subject_id'],
                'properties' => $row['properties'],
                'ip_address' => '127.0.0.1',
            ]);
        }
    }

    private function seedEmployeeLogs(): void
    {
        if (EmployeeLog::query()->where('platform', 'web')->where('user_agent', 'like', '%Seeder%')->exists()) {
            return;
        }

        User::query()
            ->whereIn('email', [
                'superadmin@yallamedia.com',
                'admin@yallamedia.com',
                'accountant@yallamedia.com',
                'linking@yallamedia.com',
            ])
            ->each(function (User $u) {
                EmployeeLog::query()->create([
                    'user_id' => $u->id,
                    'action' => 'login',
                    'ip_address' => '192.168.1.'.(10 + ($u->id % 200)),
                    'user_agent' => 'Mozilla/5.0 (Demo) Seeder',
                    'platform' => 'web',
                    'logged_in_at' => now()->subHours(2 + $u->id % 8),
                    'logged_out_at' => now()->subHours(1),
                    'session_duration_minutes' => 45,
                ]);
            });
    }

    private function seedMetaConnections(): void
    {
        $u = User::query()->where('email', 'customer05@demo.yalla')->first();
        if (! $u || MetaConnection::query()->where('user_id', $u->id)->exists()) {
            return;
        }

        MetaConnection::query()->create([
            'user_id' => $u->id,
            'access_token' => 'DEMO_PLACEHOLDER_TOKEN_NOT_VALID_FOR_META_API',
            'token_expires_at' => now()->addMonth(),
            'scopes' => 'ads_read,ads_management',
            'meta_user_id' => 'demo_meta_user_'.$u->id,
            'last_error' => null,
            'last_ad_accounts_sync_at' => now()->subHours(6),
        ]);
    }
}
