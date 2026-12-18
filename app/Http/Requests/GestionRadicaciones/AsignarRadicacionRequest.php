<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AsignarRadicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'operador_id' => ['required', 'integer', 'exists:usuarios,id'],
            'asesor_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'nota' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'operador_id.required' => 'Selecciona una operadora.',
            'operador_id.exists' => 'La operadora seleccionada no es válida.',
            'asesor_id.exists' => 'El asesor seleccionado no es válido.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
