<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    public function rules(): array
    {
        $isAdmin = $this->user()->isAdmin();

        return [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['sometimes', 'required', Rule::enum(TaskPriority::class)],
            'project_id' => $isAdmin
                ? ['sometimes', 'required', 'integer', Rule::exists('projects', 'id')->where('status', 'activo')]
                : ['prohibited'],
            'assigned_to' => $isAdmin
                ? ['nullable', 'integer', 'exists:users,id']
                : ['prohibited'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            ...(new StoreTaskRequest)->messages(),
            'project_id.prohibited' => 'Solo un administrador puede mover la tarea a otro proyecto.',
            'assigned_to.prohibited' => 'Solo un administrador puede reasignar tareas.',
        ];
    }
}
