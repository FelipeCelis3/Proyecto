<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CambiarPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $minimo = $this->user()?->tieneRol('usuario')
            ? max(8, (int) config('radicacion.firma_password.min_caracteres', 10))
            : 8;

        return [
            'password_actual' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min($minimo)->mixedCase()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        $minimo = $this->user()?->tieneRol('usuario')
            ? max(8, (int) config('radicacion.firma_password.min_caracteres', 10))
            : 8;

        return [
            'password_actual.required' => 'Escribe tu contraseña actual.',
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.required' => 'Escribe la nueva contraseña.',
            'password.confirmed' => 'La confirmación de la contraseña no coincide.',
            'password.min' => "La contraseña debe tener al menos {$minimo} caracteres.",
            'password.mixed' => 'La contraseña debe incluir mayúsculas y minúsculas.',
            'password.numbers' => 'La contraseña debe incluir al menos un número.',
        ];
    }

    public function attributes(): array
    {
        return [
            'password_actual' => 'contraseña actual',
            'password' => 'nueva contraseña',
            'password_confirmation' => 'confirmación de contraseña',
        ];
    }
}
