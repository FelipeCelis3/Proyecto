<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarPermisosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('usuarios', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['integer', 'exists:permisos,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'permisos.array' => 'La selección de permisos no es válida.',
            'permisos.*.exists' => 'Uno de los permisos seleccionados no es válido.',
        ];
    }
}
