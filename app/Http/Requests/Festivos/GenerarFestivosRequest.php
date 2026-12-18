<?php

namespace App\Http\Requests\Festivos;

use Illuminate\Foundation\Http\FormRequest;

class GenerarFestivosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esProgramador() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('anio')) {
            $this->merge(['anio' => (int) now()->format('Y')]);
        }
    }

    public function rules(): array
    {
        return [
            'anio' => ['required', 'integer', 'min:2000', 'max:2100'],
        ];
    }

    public function messages(): array
    {
        return [
            'anio.required' => 'Indica el año de los festivos.',
            'anio.integer' => 'El año debe ser un número entero.',
            'anio.min' => 'El año debe ser igual o mayor que 2000.',
            'anio.max' => 'El año debe ser igual o menor que 2100.',
        ];
    }
}
