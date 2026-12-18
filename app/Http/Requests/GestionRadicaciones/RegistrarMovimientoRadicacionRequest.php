<?php

namespace App\Http\Requests\GestionRadicaciones;

use App\Models\Pago;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class RegistrarMovimientoRadicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('gestion_radicaciones', 'crear') ?? false;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in([Pago::TIPO_PAGO, Pago::TIPO_AJUSTE])],
            'monto' => ['required', 'numeric'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nota' => ['nullable', 'string', 'max:500'],
            'token_envio' => ['required', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Seleccione el tipo de movimiento.',
            'tipo.in' => 'El tipo de movimiento no es válido.',
            'monto.required' => 'El monto es obligatorio.',
            'monto.numeric' => 'El monto debe ser un número.',
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'nota.string' => 'La nota no es válida.',
            'nota.max' => 'La nota es demasiado larga.',
            'token_envio.required' => 'Falta el token de envío del formulario.',
            'token_envio.string' => 'El token de envío no es válido.',
            'token_envio.max' => 'El token de envío no es válido.',
        ];
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->view('errors.403', [], 403));
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('tipo') === Pago::TIPO_AJUSTE && trim((string) $this->input('nota', '')) === '') {
                $validator->errors()->add('nota', 'La nota es obligatoria para registrar un ajuste.');
            }
        });
    }
}
