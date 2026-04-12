<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\User;
use App\Support\YallaJobConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class MonitorOverdueTasksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function tries(): int
    {
        return YallaJobConfig::triesAndBackoff('monitor_overdue_tasks')[0];
    }

    public function backoff(): array
    {
        return YallaJobConfig::triesAndBackoff('monitor_overdue_tasks')[1];
    }

    public function handle(): void
    {
        $adminHours = max(0, (int) config('yalla.task_escalation_admin_hours_after_due', 24));
        $superHours = max(0, (int) config('yalla.task_escalation_super_admin_hours_after_due', 72));

        Task::query()
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->orderBy('id')
            ->chunkById(100, function ($tasks) use ($adminHours, $superHours): void {
                foreach ($tasks as $task) {
                    $this->processTask($task, $adminHours, $superHours);
                }
            });
    }

    private function processTask(Task $task, int $adminHours, int $superHours): void
    {
        $due = Carbon::parse($task->due_date);
        if (now()->lessThanOrEqualTo($due)) {
            return;
        }

        if ((int) $task->escalation_level < 1) {
            $task->update([
                'escalation_level' => 1,
                'sla_first_breached_at' => now(),
            ]);
            if ($task->assigned_to) {
                SendNotificationJob::dispatch(
                    (int) $task->assigned_to,
                    'task',
                    'Overdue task',
                    'Task "'.$task->title.'" is past its due date. Please update or complete it.'
                );
            }
            Log::channel('tasks')->notice('task.sla.assignee_escalation', [
                'task_id' => $task->id,
                'due_date' => $due->toIso8601String(),
            ]);
        }

        $task->refresh();
        $adminDeadline = $due->copy()->addHours($adminHours);
        if ((int) $task->escalation_level < 2 && $adminHours > 0 && now()->greaterThanOrEqualTo($adminDeadline)) {
            $task->update(['escalation_level' => 2]);
            $this->notifyRoleGroup(
                ['admin'],
                'Overdue task (admin)',
                'Task #'.$task->id.' "'.$task->title.'" is overdue past internal SLA. Review or reassign.'
            );
            Log::channel('tasks')->notice('task.sla.admin_escalation', [
                'task_id' => $task->id,
            ]);
        }

        $task->refresh();
        $superDeadline = $due->copy()->addHours($superHours);
        if ((int) $task->escalation_level < 3 && $superHours > 0 && now()->greaterThanOrEqualTo($superDeadline)) {
            $task->update(['escalation_level' => 3]);
            $this->notifyRoleGroup(
                ['super_admin'],
                'Overdue task (executive)',
                'Task #'.$task->id.' "'.$task->title.'" exceeds escalation window. Immediate attention required.'
            );
            Log::channel('tasks')->warning('task.sla.super_admin_escalation', [
                'task_id' => $task->id,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function notifyRoleGroup(array $roles, string $title, string $body): void
    {
        $users = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->orderBy('id')
            ->get(['id']);

        foreach ($users as $u) {
            SendNotificationJob::dispatch((int) $u->id, 'admin_alert', $title, $body);
        }
    }
}
