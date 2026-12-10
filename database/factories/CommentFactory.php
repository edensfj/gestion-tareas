<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommentFactory extends Factory
{
    protected $model = Comment::class;

    public function definition(): array
    {
        return [
            'body' => fake()->randomElement([
                'Ya revisé los cambios, se ven bien.',
                'Necesito más contexto sobre el alcance de esta tarea.',
                'Quedó bloqueada por la dependencia con el equipo de infraestructura.',
                'Subí una primera versión, pendiente de revisión.',
                '¿Podemos mover la fecha de entrega al viernes?',
            ]),
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
        ];
    }
}
