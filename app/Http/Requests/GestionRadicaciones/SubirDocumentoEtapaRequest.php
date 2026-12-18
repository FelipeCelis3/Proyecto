<?php

namespace App\Http\Requests\GestionRadicaciones;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SubirDocumentoEtapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'editar') ?? false;
    }

    public function rules(): array
    {
        $maxKb = max(1, (int) round(((int) config('proceso.documentos.max_bytes', 20 * 1024 * 1024)) / 1024));

        return [
            'documento' => ['required', 'file', 'mimes:pdf', 'max:'.$maxKb],
        ];
    }

    public function messages(): array
    {
        $limiteMb = (int) round(((int) config('proceso.documentos.max_bytes', 20 * 1024 * 1024)) / (1024 * 1024));

        return [
            'documento.required' => 'Seleccione el PDF de la etapa.',
            'documento.file' => 'El documento no es válido.',
            'documento.mimes' => 'El documento debe ser un archivo PDF.',
            'documento.max' => "El PDF supera el tamaño máximo de {$limiteMb} MB.",
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }
}
