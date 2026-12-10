<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Models\TaskLog;
use App\Models\User;
use App\Notifications\TaskStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class RecordTaskStatusChange implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(TaskStatusChanged $event): void
    {
        $task = $event->task->loadMissing(['project.owner', 'assignee']);

        TaskLog::create([
            'task_id' => $task->id,
            'user_id' => $event->changedBy?->id,
            'action' => 'status_changed',
            'from_status' => $event->from,
            'to_status' => $event->to,
        ]);

        Log::channel(config('logging.default'))->info('Cambio de estado de tarea', [
            'task_id' => $task->id,
            'from' => $event->from->value,
            'to' => $event->to->value,
            'changed_by' => $event->changedBy?->id,
        ]);

        $recipients = collect([$task->assignee, $task->project?->owner])
            ->filter()
            ->unique('id')
            ->reject(fn (User $user): bool => $user->id === $event->changedBy?->id);

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new TaskStatusChangedNotification($task, $event->from, $event->to, $event->changedBy));
        }
    }
}
