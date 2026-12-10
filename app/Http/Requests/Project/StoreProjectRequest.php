<?php

namespace App\Http\Requests\Project;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Project::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::enum(ProjectStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del proyecto es obligatorio.',
            'name.min' => 'El nombre del proyecto debe tener al menos :min caracteres.',
            'name.max' => 'El nombre del proyecto no debe superar :max caracteres.',
            'description.max' => 'La descripción no debe superar :max caracteres.',
            'status.enum' => 'El estado del proyecto debe ser "activo" o "archivado".',
        ];
    }
}
