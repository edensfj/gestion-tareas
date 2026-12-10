<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Task::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')->where('status', 'activo')],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El título de la tarea es obligatorio.',
            'title.min' => 'El título debe tener al menos :min caracteres.',
            'title.max' => 'El título no debe superar :max caracteres.',
            'description.max' => 'La descripción no debe superar :max caracteres.',
            'priority.required' => 'Selecciona una prioridad.',
            'priority.enum' => 'La prioridad debe ser baja, media, alta o crítica.',
            'project_id.required' => 'Selecciona el proyecto al que pertenece la tarea.',
            'project_id.exists' => 'El proyecto no existe o está archivado.',
            'assigned_to.exists' => 'El usuario asignado no existe.',
            'due_date.date' => 'La fecha de vencimiento no es válida.',
            'due_date.after_or_equal' => 'La fecha de vencimiento no puede estar en el pasado.',
        ];
    }
}
