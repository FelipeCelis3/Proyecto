<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class MoverRadicacionFirmaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'firma_id' => ['required', 'integer', 'exists:firmas,id'],
            'nota' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'firma_id.required' => 'Selecciona la firma de destino.',
            'firma_id.integer' => 'La firma de destino no es válida.',
            'firma_id.exists' => 'La firma de destino no existe.',
            'nota.required' => 'La nota del movimiento es obligatoria.',
            'nota.max' => 'La nota del movimiento es demasiado larga.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
