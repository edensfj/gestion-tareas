<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Events\TaskBoardUpdated;
use App\Events\TaskStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\ChangeTaskStatusRequest;
use App\Http\Requests\Task\IndexTaskRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    public function index(IndexTaskRequest $request): AnonymousResourceCollection
    {
        $tasks = $this->filteredQuery($request)
            ->with(['assignee', 'project'])
            ->withCount('comments')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        $counts = Task::query()
            ->visibleTo($request->user())
            ->filter($request->only(['priority', 'project_id', 'assigned_to', 'search']))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return TaskResource::collection($tasks)->additional([
            'counts' => collect(TaskStatus::cases())
                ->mapWithKeys(fn (TaskStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])
                ->put('all', (int) $counts->sum()),
        ]);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = Task::create([
            ...$request->validated(),
            'status' => TaskStatus::Pendiente,
        ]);

        $task->logs()->create([
            'user_id' => $request->user()->id,
            'action' => 'created',
            'to_status' => TaskStatus::Pendiente,
        ]);

        TaskBoardUpdated::dispatch($task, 'created');

        return TaskResource::make($task->load(['assignee', 'project']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        return TaskResource::make($task->load([
            'assignee',
            'project',
            'comments' => fn ($query) => $query->with('user')->latest(),
            'logs' => fn ($query) => $query->with('user')->latest(),
        ]));
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $task->update($request->validated());

        TaskBoardUpdated::dispatch($task, 'updated');

        return TaskResource::make($task->load(['assignee', 'project']));
    }

    public function changeStatus(ChangeTaskStatusRequest $request, Task $task): TaskResource
    {
        $from = $task->status;
        $to = $request->enum('status', TaskStatus::class);

        DB::transaction(function () use ($task, $to): void {
            $task->update([
                'status' => $to,
                'completed_at' => $to === TaskStatus::Completada ? now() : null,
            ]);
        });

        TaskStatusChanged::dispatch($task, $from, $to, $request->user());
        TaskBoardUpdated::dispatch($task, 'status_changed');

        return TaskResource::make($task->load(['assignee', 'project']));
    }

    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        TaskBoardUpdated::dispatch($task, 'deleted');

        return response()->json(['message' => 'Tarea eliminada correctamente.']);
    }

    public function export(IndexTaskRequest $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)->with(['assignee', 'project']);

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Título', 'Proyecto', 'Estado', 'Prioridad', 'Asignado a', 'Fecha límite', 'Completada', 'Creada'], ';');

            $query->chunk(200, function ($tasks) use ($handle): void {
                foreach ($tasks as $task) {
                    fputcsv($handle, [
                        $task->id,
                        $task->title,
                        $task->project?->name,
                        $task->status->label(),
                        $task->priority->label(),
                        $task->assignee?->name ?? 'Sin asignar',
                        $task->due_date?->toDateString(),
                        $task->completed_at?->toDateTimeString(),
                        $task->created_at?->toDateTimeString(),
                    ], ';');
                }
            });

            fclose($handle);
        }, 'tareas-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $sort = $request->input('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        return Task::query()
            ->visibleTo($request->user())
            ->filter($request->only(['status', 'priority', 'project_id', 'assigned_to', 'search']))
            ->when(
                $column === 'priority',
                fn (Builder $query) => $query->orderByRaw("CASE priority WHEN 'critica' THEN 4 WHEN 'alta' THEN 3 WHEN 'media' THEN 2 ELSE 1 END {$direction}"),
                fn (Builder $query) => $query->orderBy($column, $direction),
            )
            ->orderByDesc('id');
    }
}
