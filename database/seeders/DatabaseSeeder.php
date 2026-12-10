<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Laura Gómez',
            'email' => 'admin@qvox.test',
        ]);

        $members = collect([
            ['name' => 'Carlos Ramírez', 'email' => 'carlos@qvox.test'],
            ['name' => 'Valentina Torres', 'email' => 'valentina@qvox.test'],
            ['name' => 'Andrés Martínez', 'email' => 'andres@qvox.test'],
        ])->map(fn (array $data) => User::factory()->create($data));

        User::factory()->inactive()->create([
            'name' => 'Sofía Herrera',
            'email' => 'sofia@qvox.test',
        ]);

        $team = $members->push($admin);

        $projects = collect([
            ['name' => 'Portal de clientes', 'description' => 'Autoservicio para que los clientes consulten facturas, tickets y el estado de sus pedidos.'],
            ['name' => 'App móvil de pedidos', 'description' => 'Aplicación móvil para que la fuerza de ventas registre pedidos en campo, incluso sin conexión.'],
            ['name' => 'Migración a la nube', 'description' => 'Traslado de los servicios on-premise a infraestructura cloud con alta disponibilidad.'],
        ])->map(fn (array $data) => Project::factory()->for($admin, 'owner')->create($data));

        $projects->last()->update(['status' => 'archivado']);

        foreach ($projects as $project) {
            Task::factory()
                ->count(6)
                ->for($project)
                ->sequence(fn ($sequence) => ['assigned_to' => $members[$sequence->index % $members->count()]->id])
                ->create()
                ->each(function (Task $task) use ($team, $admin): void {
                    Comment::factory()
                        ->count(fake()->numberBetween(0, 3))
                        ->for($task)
                        ->sequence(fn () => ['user_id' => $team->random()->id])
                        ->create();

                    if ($task->status !== TaskStatus::Pendiente) {
                        TaskLog::create([
                            'task_id' => $task->id,
                            'user_id' => $task->assigned_to ?? $admin->id,
                            'action' => 'status_changed',
                            'from_status' => TaskStatus::Pendiente,
                            'to_status' => $task->status,
                        ]);
                    }
                });
        }
    }
}
