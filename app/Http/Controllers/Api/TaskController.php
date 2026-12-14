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
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Writer;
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
            ->filter($request->only(['priority', 'project_id', 'assigned_to', 'due', 'search']))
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
        $previousAssigneeId = $task->assigned_to;
        $previousProjectId = $task->project_id;

        $task->update($request->validated());

        TaskBoardUpdated::dispatch($task, 'updated', $previousAssigneeId, $previousProjectId);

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
            $border = new Border(...array_map(
                fn (BorderName $name) => new BorderPart($name, 'D0D5DB', BorderWidth::THIN, BorderStyle::SOLID),
                BorderName::cases(),
            ));
            $base = (new Style)->withFontName('Calibri')->withFontSize(11)->withBorder($border)->withCellVerticalAlignment(CellVerticalAlignment::CENTER);
            $header = $base->withFontBold(true)->withFontColor(Color::WHITE)->withBackgroundColor('DC143C')->withCellAlignment(CellAlignment::CENTER);
            $striped = $base->withBackgroundColor('F7F8FA');
            $statusColors = [
                TaskStatus::Pendiente->value => ['637381', 'EDEFF2'],
                TaskStatus::EnProgreso->value => ['006C9C', 'CAFDF5'],
                TaskStatus::EnRevision->value => ['B76E00', 'FFF5CC'],
                TaskStatus::Completada->value => ['118D57', 'D3FCD2'],
            ];

            $writer = new Writer(new Options(
                DEFAULT_ROW_HEIGHT: 20,
                pageSetup: new PageSetup(PageOrientation::LANDSCAPE, PaperSize::A4, fitToHeight: 0, fitToWidth: 1),
            ));
            $writer->openToFile('php://output');
            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Tareas');
            $sheet->setSheetView((new SheetView)->withFreezeRow(2)->withShowGridLines(false));

            foreach ([8, 48, 26, 16, 12, 24, 14, 20, 20] as $column => $width) {
                $sheet->setColumnWidth($width, $column + 1);
            }

            $headings = ['ID', 'Título', 'Proyecto', 'Estado', 'Prioridad', 'Asignado a', 'Fecha límite', 'Completada', 'Creada'];
            $writer->addRow(Row::fromValuesWithStyle($headings, $header, 26));

            $index = 0;
            $query->chunk(200, function ($tasks) use ($writer, $base, $striped, $statusColors, &$index): void {
                foreach ($tasks as $task) {
                    $style = $index++ % 2 === 1 ? $striped : $base;
                    [$statusFont, $statusFill] = $statusColors[$task->status->value];
                    $isOverdue = $task->due_date?->isBefore(today()) && $task->status !== TaskStatus::Completada;
                    $date = $style->withFormat('dd/mm/yyyy')->withCellAlignment(CellAlignment::CENTER);
                    $dateTime = $style->withFormat('dd/mm/yyyy hh:mm')->withCellAlignment(CellAlignment::CENTER);

                    $writer->addRow(new Row([
                        Cell::fromValue($task->id, $style->withCellAlignment(CellAlignment::CENTER)),
                        Cell::fromValue($task->title, $style->withShouldWrapText(true)),
                        Cell::fromValue($task->project?->name, $style),
                        Cell::fromValue($task->status->label(), $style->withFontBold(true)->withFontColor($statusFont)->withBackgroundColor($statusFill)->withCellAlignment(CellAlignment::CENTER)),
                        Cell::fromValue($task->priority->label(), $style->withCellAlignment(CellAlignment::CENTER)),
                        Cell::fromValue($task->assignee?->name ?? 'Sin asignar', $task->assignee ? $style : $style->withFontItalic(true)->withFontColor('919EAB')),
                        Cell::fromValue($task->due_date?->toDateTimeImmutable(), $isOverdue ? $date->withFontBold(true)->withFontColor('B71D18') : $date),
                        Cell::fromValue($task->completed_at?->toDateTimeImmutable(), $dateTime),
                        Cell::fromValue($task->created_at?->toDateTimeImmutable(), $dateTime),
                    ]));
                }
            });

            $sheet->setAutoFilter(new AutoFilter(0, 1, count($headings) - 1, max($index + 1, 2)));
            $writer->close();
        }, 'tareas-'.now()->format('Ymd-His').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $sort = $request->input('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        return Task::query()
            ->visibleTo($request->user())
            ->filter($request->only(['status', 'priority', 'project_id', 'assigned_to', 'due', 'search']))
            ->when(
                $column === 'priority',
                fn (Builder $query) => $query->orderByRaw("CASE priority WHEN 'critica' THEN 4 WHEN 'alta' THEN 3 WHEN 'media' THEN 2 ELSE 1 END {$direction}"),
                fn (Builder $query) => $query->orderBy($column, $direction),
            )
            ->orderByDesc('id');
    }
}
