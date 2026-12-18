<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class MarcarRevisadaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'nota' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nota.required' => 'La nota de revisión es obligatoria.',
            'nota.string' => 'La nota de revisión no es válida.',
            'nota.max' => 'La nota de revisión es demasiado larga.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
