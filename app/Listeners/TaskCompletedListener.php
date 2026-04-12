<?php

namespace App\Listeners;

use App\Events\TaskCompleted;
use App\Models\Task;
use App\Services\WorkflowEngine;
use Illuminate\Support\Facades\Log;

class TaskCompletedListener
{
    public function handle(TaskCompleted $event): void
    {
        $task = Task::query()->find($event->taskId);

        Log::channel('tasks')->info('task.completed', [
            'task_id' => $event->taskId,
            'actor_id' => $event->actorUserId,
            'type' => $task?->type,
            'campaign_id' => $task?->campaign_id,
        ]);

        if ($task) {
            WorkflowEngine::onTaskCompleted($task, $event->actorUserId);
        }
    }
}
