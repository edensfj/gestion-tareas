<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Events\TaskBoardUpdated;
use App\Events\TaskStatusChanged;
use App\Listeners\RecordTaskStatusChange;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_assign_a_task(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $project = Project::factory()->for($admin, 'owner')->create();

        $this->actingAs($admin, 'api')
            ->postJson(route('api.tasks.store'), [
                'title' => 'Configurar servidor de staging',
                'priority' => 'alta',
                'project_id' => $project->id,
                'assigned_to' => $member->id,
                'due_date' => now()->addWeek()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pendiente')
            ->assertJsonPath('data.assigned_to', $member->id);

        $this->assertDatabaseHas('tasks', ['title' => 'Configurar servidor de staging', 'assigned_to' => $member->id]);
    }

    public function test_task_creation_validates_with_spanish_messages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'api')
            ->postJson(route('api.tasks.store'), ['priority' => 'urgente'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.title.0', 'El título de la tarea es obligatorio.')
            ->assertJsonPath('errors.priority.0', 'La prioridad debe ser baja, media, alta o crítica.')
            ->assertJsonPath('errors.project_id.0', 'Selecciona el proyecto al que pertenece la tarea.');
    }

    public function test_member_cannot_create_tasks(): void
    {
        $member = User::factory()->create();
        $project = Project::factory()->create();

        $this->actingAs($member, 'api')
            ->postJson(route('api.tasks.store'), ['title' => 'Tarea', 'priority' => 'baja', 'project_id' => $project->id])
            ->assertForbidden();
    }

    public function test_member_only_sees_and_manages_assigned_tasks(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create();
        $mine = Task::factory()->for($project)->create(['assigned_to' => $member->id]);
        $foreign = Task::factory()->for($project)->create(['assigned_to' => $other->id]);

        $this->actingAs($member, 'api')
            ->getJson(route('api.tasks.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);

        $this->actingAs($member, 'api')
            ->patchJson(route('api.tasks.status', $foreign), ['status' => 'en_progreso'])
            ->assertForbidden();

        $this->actingAs($member, 'api')
            ->putJson(route('api.tasks.update', $mine), ['assigned_to' => $other->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.assigned_to.0', 'Solo un administrador puede reasignar tareas.');
    }

    public function test_tasks_can_be_filtered(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        Task::factory()->for($project)->withStatus(TaskStatus::Pendiente)->create(['priority' => 'alta']);
        Task::factory()->for($project)->withStatus(TaskStatus::EnProgreso)->create(['priority' => 'alta']);
        Task::factory()->for($project)->withStatus(TaskStatus::Pendiente)->create(['priority' => 'baja']);

        $this->actingAs($admin, 'api')
            ->getJson(route('api.tasks.index', ['status' => 'pendiente', 'priority' => 'alta', 'project_id' => $project->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('counts.pendiente', 1)
            ->assertJsonPath('counts.en_progreso', 1)
            ->assertJsonPath('counts.all', 2);
    }

    public function test_tasks_can_be_filtered_by_due_today_and_overdue(): void
    {
        $admin = User::factory()->admin()->create();
        $today = Task::factory()->withStatus(TaskStatus::Pendiente)->create(['due_date' => now()->toDateString()]);
        $overdue = Task::factory()->withStatus(TaskStatus::EnProgreso)->create(['due_date' => now()->subDays(3)->toDateString()]);
        Task::factory()->withStatus(TaskStatus::Completada)->create(['due_date' => now()->subDays(3)->toDateString()]);
        Task::factory()->withStatus(TaskStatus::Pendiente)->create(['due_date' => now()->addDays(3)->toDateString()]);

        $this->actingAs($admin, 'api')
            ->getJson(route('api.tasks.index', ['due' => 'today']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $today->id);

        $this->getJson(route('api.tasks.index', ['due' => 'overdue']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $overdue->id);

        $this->getJson(route('api.tasks.index', ['due' => 'manana']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.due.0', 'El filtro de vencimiento no es válido.');
    }

    public function test_status_change_respects_valid_transitions(): void
    {
        $member = User::factory()->create();
        $task = Task::factory()->withStatus(TaskStatus::Pendiente)->create(['assigned_to' => $member->id]);

        $this->actingAs($member, 'api')
            ->patchJson(route('api.tasks.status', $task), ['status' => 'pendiente'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'La tarea ya se encuentra en estado "Pendiente".');

        $this->actingAs($member, 'api')
            ->patchJson(route('api.tasks.status', $task), ['status' => 'archivada'])
            ->assertUnprocessable();

        $this->assertSame(TaskStatus::Pendiente, $task->fresh()->status);
    }

    public function test_status_change_dispatches_event(): void
    {
        Event::fake([TaskStatusChanged::class]);

        $member = User::factory()->create();
        $task = Task::factory()->withStatus(TaskStatus::EnRevision)->create(['assigned_to' => $member->id]);

        $this->actingAs($member, 'api')
            ->patchJson(route('api.tasks.status', $task), ['status' => 'completada'])
            ->assertOk()
            ->assertJsonPath('data.status', 'completada');

        $this->assertNotNull($task->fresh()->completed_at);

        Event::assertDispatched(TaskStatusChanged::class, fn (TaskStatusChanged $event): bool => $event->task->is($task)
            && $event->from === TaskStatus::EnRevision
            && $event->to === TaskStatus::Completada);
        Event::assertListening(TaskStatusChanged::class, RecordTaskStatusChange::class);
    }

    public function test_listener_records_activity_and_notifies(): void
    {
        Notification::fake();

        $owner = User::factory()->admin()->create();
        $member = User::factory()->create();
        $project = Project::factory()->for($owner, 'owner')->create();
        $task = Task::factory()->for($project)->withStatus(TaskStatus::Pendiente)->create(['assigned_to' => $member->id]);

        $this->actingAs($member, 'api')
            ->patchJson(route('api.tasks.status', $task), ['status' => 'en_progreso'])
            ->assertOk();

        $this->assertDatabaseHas('task_logs', [
            'task_id' => $task->id,
            'user_id' => $member->id,
            'from_status' => 'pendiente',
            'to_status' => 'en_progreso',
        ]);

        Notification::assertSentTo($owner, TaskStatusChangedNotification::class);
        Notification::assertNotSentTo($member, TaskStatusChangedNotification::class);
    }

    public function test_reassigning_a_task_notifies_previous_and_new_assignee_in_realtime(): void
    {
        Event::fake([TaskBoardUpdated::class]);

        $admin = User::factory()->admin()->create();
        [$previous, $next] = User::factory()->count(2)->create();
        $task = Task::factory()->create(['assigned_to' => $previous->id]);

        $this->actingAs($admin, 'api')
            ->patchJson(route('api.tasks.update', $task), ['assigned_to' => $next->id])
            ->assertOk();

        Event::assertDispatched(TaskBoardUpdated::class, function (TaskBoardUpdated $event) use ($task, $previous, $next): bool {
            $channels = array_map(fn ($channel): string => $channel->name, $event->broadcastOn());

            return $channels === [
                "private-projects.{$task->project_id}",
                "private-App.Models.User.{$next->id}",
                "private-App.Models.User.{$previous->id}",
            ];
        });
    }

    public function test_member_can_comment_on_assigned_task(): void
    {
        $member = User::factory()->create();
        $task = Task::factory()->create(['assigned_to' => $member->id]);

        $this->actingAs($member, 'api')
            ->postJson(route('api.tasks.comments.store', $task), ['body' => 'Avance del 50%'])
            ->assertCreated()
            ->assertJsonPath('data.user.id', $member->id);

        $this->actingAs($member, 'api')
            ->postJson(route('api.tasks.comments.store', $task), ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.body.0', 'El comentario no puede estar vacío.');
    }

    public function test_admin_can_soft_delete_and_export_tasks(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create();

        $response = $this->actingAs($admin, 'api')
            ->get(route('api.tasks.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringStartsWith('PK', $response->streamedContent());

        $this->actingAs($admin, 'api')
            ->deleteJson(route('api.tasks.destroy', $task))
            ->assertOk();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }
}
