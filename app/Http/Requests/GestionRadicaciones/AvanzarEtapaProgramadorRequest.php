<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AvanzarEtapaProgramadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esProgramador() ?? false;
    }

    public function rules(): array
    {
        $maxKb = (int) round(((int) config('proceso.documentos.max_bytes', 20 * 1024 * 1024)) / 1024);

        return [
            'nota' => ['required', 'string', 'max:1000'],
            'documento' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:'.$maxKb],
        ];
    }

    public function messages(): array
    {
        return [
            'nota.required' => 'Explica por qué avanzas la etapa.',
            'nota.string' => 'La nota no es válida.',
            'nota.max' => 'La nota no puede superar los 1000 caracteres.',
            'documento.file' => 'El documento debe ser un archivo.',
            'documento.mimetypes' => 'El documento debe ser un PDF válido.',
            'documento.max' => 'El PDF supera el tamaño permitido.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
