<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Project\IndexProjectRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(IndexProjectRequest $request): AnonymousResourceCollection
    {
        $baseQuery = Project::query()
            ->visibleTo($request->user())
            ->search($request->validated('search'));

        $counts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $projects = $baseQuery
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->with(['owner', 'assignees'])
            ->withCount(['tasks', 'tasks as completed_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Completada)])
            ->latest()
            ->paginate($request->integer('per_page', 12))
            ->withQueryString();

        return ProjectResource::collection($projects)->additional([
            'counts' => collect(ProjectStatus::cases())
                ->mapWithKeys(fn (ProjectStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])
                ->put('all', (int) $counts->sum()),
        ]);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $request->user()->ownedProjects()->create($request->validated());

        return ProjectResource::make($project->load('owner'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Project $project): ProjectResource
    {
        Gate::authorize('view', $project);

        return ProjectResource::make(
            $project->load(['owner', 'assignees'])->loadCount(['tasks', 'tasks as completed_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Completada)])
        );
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->validated());

        return ProjectResource::make($project->load('owner'));
    }

    public function destroy(Project $project): JsonResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return response()->json(['message' => 'Proyecto eliminado correctamente.']);
    }
}
