<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Events\UserAccessChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\IndexUserRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(IndexUserRequest $request): AnonymousResourceCollection
    {
        $baseQuery = User::query()
            ->search($request->validated('search'))
            ->when($request->validated('role'), fn ($query, string $role) => $query->where('role', $role));

        $counts = (clone $baseQuery)
            ->selectRaw('is_active, COUNT(*) as total')
            ->groupBy('is_active')
            ->pluck('total', 'is_active');

        $users = $baseQuery
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('is_active', $status === 'active'))
            ->withCount(['assignedTasks as open_tasks_count' => fn ($query) => $query->where('status', '!=', TaskStatus::Completada)])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return UserResource::collection($users)->additional([
            'counts' => [
                'active' => (int) ($counts[1] ?? 0),
                'inactive' => (int) ($counts[0] ?? 0),
                'all' => (int) $counts->sum(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        rescue(fn () => UserAccessChanged::dispatch($user, 'created'));

        return UserResource::make($user)->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = array_filter($request->validated(), fn (mixed $value, string $key): bool => $key !== 'password' || filled($value), ARRAY_FILTER_USE_BOTH);

        $user->fill($data);
        $action = match (true) {
            $user->isDirty('is_active') => $user->is_active ? 'activated' : 'deactivated',
            $user->isDirty('role') => 'role_changed',
            default => 'updated',
        };
        $user->save();

        rescue(fn () => UserAccessChanged::dispatch($user, $action));

        return UserResource::make($user->loadCount(['assignedTasks as open_tasks_count' => fn ($query) => $query->where('status', '!=', TaskStatus::Completada)]));
    }
}
