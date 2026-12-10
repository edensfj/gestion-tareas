<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'email' => 'El campo :attribute debe ser un correo electrónico válido.',
    'max' => [
        'string' => 'El campo :attribute no debe superar :max caracteres.',
        'numeric' => 'El campo :attribute no debe ser mayor a :max.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
    ],
    'integer' => 'El campo :attribute debe ser un número entero.',
    'exists' => 'El :attribute seleccionado no existe.',
    'in' => 'El :attribute seleccionado no es válido.',
    'enum' => 'El :attribute seleccionado no es válido.',
    'date' => 'El campo :attribute debe ser una fecha válida.',
    'after_or_equal' => 'El campo :attribute debe ser una fecha posterior o igual a :date.',
    'prohibited' => 'No tienes permiso para modificar el campo :attribute.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'attributes' => [],
];
