<?php

namespace App\Http\Requests\GestionRadicaciones;

use App\Models\Radicacion;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ActualizarRadicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'editar') ?? false;
    }

    public function rules(): array
    {
        return [
            'valor_total' => ['nullable', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'tipo_proceso' => ['nullable', Rule::in(array_keys((array) config('radicacion.tipos_proceso', [])))],
            'area' => ['nullable', 'string', Rule::in(array_keys((array) config('radicacion.areas', [])))],
            'asesor_id' => ['nullable', 'integer', 'exists:usuarios,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'valor_total.numeric' => 'El valor total debe ser un número.',
            'valor_total.min' => 'El valor total debe ser mayor que cero.',
            'valor_total.max' => 'El valor total es demasiado alto.',
            'tipo_proceso.in' => 'El tipo de proceso no es válido.',
            'area.in' => 'El área no es válida.',
            'asesor_id.integer' => 'El asesor no es válido.',
            'asesor_id.exists' => 'El asesor no existe.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $tieneDatos = collect(['valor_total', 'tipo_proceso', 'area', 'asesor_id'])
                ->contains(fn (string $campo) => $this->exists($campo));

            if (! $tieneDatos) {
                $validator->errors()->add('valor_total', 'Indique al menos un dato para actualizar.');
            }
        });
    }
}
