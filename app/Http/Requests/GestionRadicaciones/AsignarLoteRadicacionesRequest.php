<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AsignarLoteRadicacionesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'radicacion_ids' => ['required', 'array', 'min:1'],
            'radicacion_ids.*' => ['integer', 'exists:radicaciones,id'],
            'operador_id' => ['required', 'integer', 'exists:usuarios,id'],
            'asesor_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'nota' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'radicacion_ids.required' => 'Selecciona al menos una radicación.',
            'radicacion_ids.min' => 'Selecciona al menos una radicación.',
            'operador_id.required' => 'Selecciona una operadora.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
