<?php

namespace Tests\Unit;

use App\Enums\TaskStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TaskStatusTransitionTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            'pendiente a en progreso' => [TaskStatus::Pendiente, TaskStatus::EnProgreso, true],
            'pendiente a completada' => [TaskStatus::Pendiente, TaskStatus::Completada, true],
            'pendiente a en revision' => [TaskStatus::Pendiente, TaskStatus::EnRevision, true],
            'en progreso a en revision' => [TaskStatus::EnProgreso, TaskStatus::EnRevision, true],
            'en progreso a completada' => [TaskStatus::EnProgreso, TaskStatus::Completada, true],
            'en revision a completada' => [TaskStatus::EnRevision, TaskStatus::Completada, true],
            'en revision a en progreso' => [TaskStatus::EnRevision, TaskStatus::EnProgreso, true],
            'completada a en revision' => [TaskStatus::Completada, TaskStatus::EnRevision, true],
            'completada a pendiente' => [TaskStatus::Completada, TaskStatus::Pendiente, true],
            'completada a en progreso' => [TaskStatus::Completada, TaskStatus::EnProgreso, true],
            'en revision a pendiente' => [TaskStatus::EnRevision, TaskStatus::Pendiente, true],
            'mismo estado' => [TaskStatus::Pendiente, TaskStatus::Pendiente, false],
            'completada a completada' => [TaskStatus::Completada, TaskStatus::Completada, false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_status_transition_rules(TaskStatus $from, TaskStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }
}
