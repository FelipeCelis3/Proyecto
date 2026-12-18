<?php

namespace App\Http\Requests\Firmas;

use App\Models\Firma;
use App\Services\FirmaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarFirmaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('firmas', 'editar') ?? false;
    }

    public function rules(): array
    {
        /** @var Firma $firma */
        $firma = $this->route('firma');

        return [
            'nombre' => ['required', 'string', 'max:'.Firma::NOMBRE_MAX],
            'nombre_normalizado' => [
                'required',
                'string',
                'max:'.Firma::NOMBRE_MAX,
                Rule::unique('firmas', 'nombre_normalizado')->ignore($firma->id),
            ],
            'operador_id' => [
                'nullable',
                'integer',
                Rule::exists('usuarios', 'id')->where(fn ($q) => $q
                    ->where('activo', true)
                    ->whereIn('rol_id', \App\Models\Role::query()->where('slug', 'operador')->select('id'))),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) $this->input('nombre')));

        $this->merge([
            'nombre' => $nombre,
            'nombre_normalizado' => app(FirmaService::class)->normalizar($nombre),
        ]);
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre de la firma.',
            'nombre.max' => 'El nombre de la firma es demasiado largo.',
            'nombre_normalizado.unique' => 'Ya existe una firma con ese nombre.',
            'operador_id.exists' => 'La operadora seleccionada no está activa o no es válida.',
        ];
    }
}
