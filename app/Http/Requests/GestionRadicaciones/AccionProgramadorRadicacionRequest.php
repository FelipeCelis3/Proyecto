<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AccionProgramadorRadicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esProgramador() ?? false;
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
            'nota.required' => 'La nota es obligatoria para esta acción.',
            'nota.string' => 'La nota no es válida.',
            'nota.max' => 'La nota no puede superar los 1000 caracteres.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
