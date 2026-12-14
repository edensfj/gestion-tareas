<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'description', 'status', 'priority', 'project_id', 'assigned_to', 'due_date', 'completed_at'];

    protected $attributes = [
        'status' => 'pendiente',
        'priority' => 'media',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where('assigned_to', $user->id);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $q, string $priority) => $q->where('priority', $priority))
            ->when($filters['project_id'] ?? null, fn (Builder $q, int|string $projectId) => $q->where('project_id', $projectId))
            ->when($filters['assigned_to'] ?? null, fn (Builder $q, int|string $userId) => $q->where('assigned_to', $userId))
            ->when($filters['due'] ?? null, fn (Builder $q, string $due) => $q
                ->where('status', '!=', TaskStatus::Completada->value)
                ->whereDate('due_date', $due === 'today' ? '=' : '<', now()->toDateString()))
            ->when($filters['search'] ?? null, function (Builder $q, string $term): void {
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            });
    }

    public function scopeDueSoon(Builder $query, int $days = 7): Builder
    {
        return $query
            ->whereNotNull('due_date')
            ->where('status', '!=', TaskStatus::Completada->value)
            ->whereDate('due_date', '<=', now()->addDays($days)->toDateString())
            ->orderBy('due_date');
    }
}
