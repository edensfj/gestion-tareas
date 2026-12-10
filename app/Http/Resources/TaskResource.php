<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'project_id' => $this->project_id,
            'assigned_to' => $this->assigned_to,
            'due_date' => $this->due_date?->toDateString(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'is_overdue' => $this->due_date !== null && $this->completed_at === null && $this->due_date->isPast() && ! $this->due_date->isToday(),
            'allowed_transitions' => array_map(fn ($status) => $status->value, $this->status->allowedTransitions()),
            'project' => ProjectResource::make($this->whenLoaded('project')),
            'assignee' => UserResource::make($this->whenLoaded('assignee')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'logs' => TaskLogResource::collection($this->whenLoaded('logs')),
            'comments_count' => $this->whenCounted('comments'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
