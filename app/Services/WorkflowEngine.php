<?php

namespace App\Services;

use App\Models\SubscriptionRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowHistory;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStage;
use Illuminate\Support\Carbon;

class WorkflowEngine
{
    public const DEFINITION_KEY_SUBSCRIPTION = 'client_onboarding';

    public static function startSubscriptionWorkflow(SubscriptionRequest $request): void
    {
        $def = WorkflowDefinition::query()->where('key', self::DEFINITION_KEY_SUBSCRIPTION)->first();
        if (! $def) {
            return;
        }

        /** @var WorkflowStage|null $first */
        $first = $def->stages()->orderBy('sort_order')->first();
        if (! $first) {
            return;
        }

        $instance = WorkflowInstance::query()->create([
            'workflow_definition_id' => $def->id,
            'subject_type' => SubscriptionRequest::class,
            'subject_id' => $request->id,
            'current_stage_id' => $first->id,
            'status' => 'active',
        ]);

        self::createTaskForStage($instance, $first, $request, null);
    }

    public static function createTaskForStage(
        WorkflowInstance $instance,
        WorkflowStage $stage,
        SubscriptionRequest $request,
        ?int $createdBy,
    ): Task {
        $assignee = self::resolveAssignee($stage);
        $hours = max(1, (int) config('yalla.task_sla_hours', 48));

        $task = Task::query()->create([
            'title' => $stage->name_ar,
            'description' => json_encode([
                'subscription_request_id' => $request->id,
                'email' => $request->email,
                'name' => $request->name,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'type' => $stage->task_type,
            'status' => 'pending',
            'priority' => 'medium',
            'assigned_to' => $assignee?->id,
            'subscription_request_id' => $request->id,
            'created_by' => $createdBy,
            'due_date' => Carbon::now()->addHours($hours),
            'workflow_instance_id' => $instance->id,
            'workflow_stage_id' => $stage->id,
            'priority_source' => 'tier',
        ]);

        if ($assignee) {
            TaskAutomationService::notifyTaskAssigned($task, $assignee);
        }

        return $task;
    }

    public static function resolveAssignee(WorkflowStage $stage): ?User
    {
        if ($stage->assignee_role) {
            $q = User::query()->role($stage->assignee_role)->where('status', 'active')->orderBy('id');
            if ($stage->assignee_employee_type) {
                $q->where('employee_type', $stage->assignee_employee_type);
            }

            return $q->first();
        }

        return TaskAutomationService::firstAdminUser();
    }

    public static function onTaskCompleted(Task $task, int $actorUserId): void
    {
        if (! $task->workflow_instance_id || ! $task->workflow_stage_id) {
            return;
        }

        $instance = WorkflowInstance::query()
            ->with(['definition.stages'])
            ->find($task->workflow_instance_id);
        if (! $instance || $instance->status !== 'active') {
            return;
        }

        $completedStage = WorkflowStage::query()->find($task->workflow_stage_id);
        if (! $completedStage) {
            return;
        }

        $subject = $instance->subject;
        if (! $subject instanceof SubscriptionRequest) {
            return;
        }

        $next = WorkflowStage::query()
            ->where('workflow_definition_id', $instance->workflow_definition_id)
            ->where('sort_order', '>', $completedStage->sort_order)
            ->orderBy('sort_order')
            ->first();

        WorkflowHistory::query()->create([
            'workflow_instance_id' => $instance->id,
            'from_stage_id' => $completedStage->id,
            'to_stage_id' => $next?->id,
            'task_id' => $task->id,
            'actor_id' => $actorUserId,
            'notes' => $task->notes,
        ]);

        if ($next) {
            $instance->update(['current_stage_id' => $next->id]);
            self::createTaskForStage($instance, $next, $subject, $actorUserId);

            return;
        }

        $instance->update([
            'current_stage_id' => null,
            'status' => 'completed',
        ]);

        if ($subject->user_id) {
            $subject->update(['status' => 'converted']);
        }
    }
}
