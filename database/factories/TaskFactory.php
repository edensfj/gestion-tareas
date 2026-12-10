<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        $status = fake()->randomElement(TaskStatus::cases());

        return [
            'title' => fake()->randomElement([
                'Diseñar modelo de base de datos',
                'Configurar pipeline de CI/CD',
                'Implementar autenticación con JWT',
                'Crear maquetas del dashboard',
                'Escribir pruebas de integración',
                'Optimizar consultas lentas',
                'Revisar accesibilidad del formulario de registro',
                'Documentar endpoints de la API',
                'Corregir error en exportación de reportes',
                'Configurar notificaciones por correo',
                'Actualizar dependencias del proyecto',
                'Preparar demo para el cliente',
            ]),
            'description' => fake()->paragraph(),
            'status' => $status,
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'project_id' => Project::factory(),
            'assigned_to' => null,
            'due_date' => fake()->optional(0.8)->dateTimeBetween('-5 days', '+20 days'),
            'completed_at' => $status === TaskStatus::Completada ? now()->subDays(fake()->numberBetween(0, 10)) : null,
        ];
    }

    public function withStatus(TaskStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'completed_at' => $status === TaskStatus::Completada ? now() : null,
        ]);
    }
}
