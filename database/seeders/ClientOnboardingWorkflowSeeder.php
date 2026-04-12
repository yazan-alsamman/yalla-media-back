<?php

namespace Database\Seeders;

use App\Models\WorkflowDefinition;
use App\Models\WorkflowStage;
use Illuminate\Database\Seeder;

class ClientOnboardingWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $def = WorkflowDefinition::query()->firstOrCreate(
            ['key' => 'client_onboarding'],
            ['version' => 1, 'name' => 'سير عمل اشتراك العميل']
        );

        if ($def->stages()->exists()) {
            return;
        }

        WorkflowStage::query()->create([
            'workflow_definition_id' => $def->id,
            'sort_order' => 1,
            'stage_key' => 'subscription_intake',
            'name_ar' => 'مراجعة طلب اشتراك جديد',
            'task_type' => 'subscription_intake',
            'assignee_role' => 'admin',
            'assignee_employee_type' => null,
        ]);

        WorkflowStage::query()->create([
            'workflow_definition_id' => $def->id,
            'sort_order' => 2,
            'stage_key' => 'account_provisioning',
            'name_ar' => 'إنشاء حساب العميل وإرسال بيانات الدخول',
            'task_type' => 'account_provisioning',
            'assignee_role' => 'admin',
            'assignee_employee_type' => null,
        ]);
    }
}
