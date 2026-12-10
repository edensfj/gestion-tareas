<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Portal de clientes',
                'App móvil de pedidos',
                'Migración a la nube',
                'Rediseño del sitio web',
                'Plataforma de analítica',
                'Integración con pasarela de pagos',
            ]).' '.fake()->unique()->numberBetween(2026, 2099),
            'description' => fake()->randomElement([
                'Iniciativa estratégica para mejorar la experiencia de los clientes y reducir los tiempos de respuesta.',
                'Modernización de la plataforma actual con foco en escalabilidad y seguridad.',
                'Proyecto transversal con participación de los equipos de producto, desarrollo y operaciones.',
            ]),
            'status' => ProjectStatus::Activo,
            'owner_id' => User::factory()->admin(),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::Archivado,
        ]);
    }
}
