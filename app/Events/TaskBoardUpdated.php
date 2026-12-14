<?php

namespace App\Events;

use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskBoardUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Task $task,
        public string $action,
        public ?int $previousAssigneeId = null,
        public ?int $previousProjectId = null,
    ) {}

    public function broadcastOn(): array
    {
        $projects = array_unique(array_filter([$this->task->project_id, $this->previousProjectId]));
        $assignees = array_unique(array_filter([$this->task->assigned_to, $this->previousAssigneeId]));

        return [
            ...array_map(fn (int $id) => new PrivateChannel("projects.{$id}"), $projects),
            ...array_map(fn (int $id) => new PrivateChannel("App.Models.User.{$id}"), $assignees),
        ];
    }

    public function broadcastAs(): string
    {
        return 'task.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'task' => TaskResource::make($this->task->loadMissing(['assignee']))->resolve(),
        ];
    }
}
