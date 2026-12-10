<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $byStatus = Task::query()->visibleTo($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byPriority = Task::query()->visibleTo($user)
            ->where('status', '!=', TaskStatus::Completada)
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $completedPerDay = Task::query()->visibleTo($user)
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(completed_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $workload = $user->isAdmin()
            ? User::query()
                ->whereHas('assignedTasks')
                ->withCount([
                    'assignedTasks as open_count' => fn ($query) => $query->where('status', '!=', TaskStatus::Completada),
                    'assignedTasks as completed_count' => fn ($query) => $query->where('status', TaskStatus::Completada),
                ])
                ->orderByDesc('open_count')
                ->limit(6)
                ->get()
                ->map(fn (User $member): array => [
                    'id' => $member->id,
                    'label' => $member->name,
                    'avatar' => $member->avatar,
                    'open' => (int) $member->open_count,
                    'completed' => (int) $member->completed_count,
                ])
            : Project::query()
                ->visibleTo($user)
                ->withCount([
                    'tasks as open_count' => fn ($query) => $query->where('assigned_to', $user->id)->where('status', '!=', TaskStatus::Completada),
                    'tasks as completed_count' => fn ($query) => $query->where('assigned_to', $user->id)->where('status', TaskStatus::Completada),
                ])
                ->orderByDesc('open_count')
                ->limit(6)
                ->get()
                ->map(fn (Project $project): array => [
                    'id' => $project->id,
                    'label' => $project->name,
                    'avatar' => null,
                    'open' => (int) $project->open_count,
                    'completed' => (int) $project->completed_count,
                ]);

        $dueSoon = Task::query()->visibleTo($user)
            ->dueSoon(7)
            ->with(['assignee', 'project'])
            ->limit(8)
            ->get();

        return response()->json([
            'data' => [
                'by_status' => collect(TaskStatus::cases())->mapWithKeys(fn (TaskStatus $status) => [$status->value => (int) ($byStatus[$status->value] ?? 0)]),
                'by_priority' => collect(TaskPriority::cases())->mapWithKeys(fn (TaskPriority $priority) => [$priority->value => (int) ($byPriority[$priority->value] ?? 0)]),
                'completed_per_day' => collect(range(13, 0))->map(function (int $daysAgo) use ($completedPerDay): array {
                    $day = now()->subDays($daysAgo)->toDateString();

                    return ['date' => $day, 'total' => (int) ($completedPerDay[$day] ?? 0)];
                })->values(),
                'overdue' => Task::query()->visibleTo($user)
                    ->where('status', '!=', TaskStatus::Completada)
                    ->whereDate('due_date', '<', now()->toDateString())
                    ->count(),
                'due_soon' => TaskResource::collection($dueSoon),
                'total' => (int) $byStatus->sum(),
                'workload_type' => $user->isAdmin() ? 'assignee' : 'project',
                'workload' => $workload->values(),
            ],
        ]);
    }
}
