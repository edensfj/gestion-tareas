<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pendiente = 'pendiente';
    case EnProgreso = 'en_progreso';
    case EnRevision = 'en_revision';
    case Completada = 'completada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProgreso => 'En progreso',
            self::EnRevision => 'En revisión',
            self::Completada => 'Completada',
        };
    }

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pendiente => [self::EnProgreso],
            self::EnProgreso => [self::Pendiente, self::EnRevision],
            self::EnRevision => [self::EnProgreso, self::Completada],
            self::Completada => [self::EnRevision],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public static function transitionMap(): array
    {
        $map = [];

        foreach (self::cases() as $status) {
            $map[$status->value] = array_map(fn (self $target): string => $target->value, $status->allowedTransitions());
        }

        return $map;
    }
}
