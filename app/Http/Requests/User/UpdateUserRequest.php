<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $isSelf = $target instanceof User && $target->is($this->user());

        return [
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:120'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target)],
            'role' => [
                'sometimes',
                Rule::enum(UserRole::class),
                function (string $attribute, mixed $value, Closure $fail) use ($isSelf): void {
                    if ($isSelf && $value !== UserRole::Admin->value) {
                        $fail('No puedes quitarte tu propio rol de administrador.');
                    }
                },
            ],
            'password' => ['nullable', 'string', Password::min(8)],
            'is_active' => [
                'sometimes',
                'boolean',
                function (string $attribute, mixed $value, Closure $fail) use ($isSelf): void {
                    if ($isSelf && ! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $fail('No puedes desactivar tu propia cuenta.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.min' => 'El nombre debe tener al menos :min caracteres.',
            'name.max' => 'El nombre no debe superar :max caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe un usuario con este correo electrónico.',
            'role.enum' => 'El rol debe ser "admin" o "member".',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'is_active.boolean' => 'El estado del usuario no es válido.',
        ];
    }
}
