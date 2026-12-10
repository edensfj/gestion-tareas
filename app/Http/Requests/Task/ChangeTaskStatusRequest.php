<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('task'));
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::enum(TaskStatus::class),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $target = TaskStatus::tryFrom((string) $value);
                    $current = $this->route('task')->status;

                    if ($target === null) {
                        return;
                    }

                    if ($target === $current) {
                        $fail("La tarea ya se encuentra en estado \"{$current->label()}\".");

                        return;
                    }

                    if (! $current->canTransitionTo($target)) {
                        $allowed = collect($current->allowedTransitions())
                            ->map(fn (TaskStatus $status): string => "\"{$status->label()}\"")
                            ->implode(' o ');

                        $fail("No se puede pasar de \"{$current->label()}\" a \"{$target->label()}\". Transiciones permitidas: {$allowed}.");
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Debes indicar el nuevo estado de la tarea.',
            'status.enum' => 'El estado debe ser pendiente, en progreso, en revisión o completada.',
        ];
    }
}
