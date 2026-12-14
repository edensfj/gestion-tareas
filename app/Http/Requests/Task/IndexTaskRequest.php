<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due' => ['nullable', Rule::in(['today', 'overdue'])],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['due_date', '-due_date', 'created_at', '-created_at', 'priority', '-priority'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.enum' => 'El estado de la tarea no es válido.',
            'priority.enum' => 'La prioridad de la tarea no es válida.',
            'project_id.exists' => 'El proyecto seleccionado no existe.',
            'assigned_to.exists' => 'El usuario seleccionado no existe.',
            'due.in' => 'El filtro de vencimiento no es válido.',
            'sort.in' => 'El criterio de ordenamiento no es válido.',
            'per_page.max' => 'No se pueden solicitar más de :max registros por página.',
        ];
    }
}
