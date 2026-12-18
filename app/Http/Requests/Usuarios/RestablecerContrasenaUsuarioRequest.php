<?php

namespace App\Http\Requests\Usuarios;

use Illuminate\Foundation\Http\FormRequest;

class RestablecerContrasenaUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('usuarios', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
