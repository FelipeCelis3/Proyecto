<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class RecepcionRadicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $camposSistema = (array) config('radicacion.campos_sistema', []);
        $campoCorreo = (string) ($camposSistema['correo'] ?? 'correo');
        $campoNombre = (string) ($camposSistema['nombre'] ?? 'nombre');
        $campoCedula = (string) ($camposSistema['cedula'] ?? 'cedula');
        $campoFirma = (string) ($camposSistema['firma'] ?? 'firma');
        $campoTipo = (string) ($camposSistema['tipo_proceso'] ?? 'tipo_proceso');
        $campoArea = (string) ($camposSistema['area'] ?? 'area');

        return [
            'identificador_envio' => ['required', 'string', 'max:100'],
            $campoCorreo => ['required', 'string', 'email', 'max:255'],
            // Acepta clave nueva "nombre" o compatibilidad "nombre_titular"
            $campoNombre => ['required_without:nombre_titular', 'string', 'max:255'],
            'nombre_titular' => ['required_without:'.$campoNombre, 'string', 'max:255'],
            $campoCedula => ['required', 'string', 'regex:/^[0-9]{5,20}$/'],
            $campoFirma => ['required', 'string', 'min:3', 'max:80'],
            $campoTipo => ['required', 'string', Rule::in(array_keys((array) config('radicacion.tipos_proceso', [])))],
            $campoArea => [
                'nullable',
                'string',
                Rule::in(array_keys((array) config('radicacion.areas', []))),
                Rule::requiredIf(fn () => $this->input($campoTipo) === 'conciliacion_extrajudicial' || $this->input('tipo_proceso') === 'conciliacion_extrajudicial'),
            ],
            'archivos' => [
                'nullable',
                'array',
                'max:'.max(0, (int) config('radicacion.archivos.max_archivos', 20)),
            ],
            'archivos.*.nombre' => ['required', 'string', 'max:255'],
            'archivos.*.tamano' => [
                'required',
                'integer',
                'min:1',
                'max:'.max(1, (int) config('radicacion.archivos.max_bytes', 200 * 1024 * 1024)),
            ],
            'archivos.*.tipo' => ['required', 'string', 'max:150'],
            'archivos.*.sha256' => ['required', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $archivos = $this->input('archivos');
            if (! is_array($archivos)) {
                return;
            }

            $total = 0;
            foreach ($archivos as $archivo) {
                if (is_array($archivo) && isset($archivo['tamano']) && is_numeric($archivo['tamano'])) {
                    $total += (int) $archivo['tamano'];
                }
            }

            $maxTotal = max(1, (int) config('radicacion.archivos.max_total_bytes', 200 * 1024 * 1024));
            if ($total > $maxTotal) {
                $limiteMb = (int) round($maxTotal / (1024 * 1024));
                $validator->errors()->add('archivos', "La suma de los archivos supera el límite de {$limiteMb} MB por envío.");
            }
        });
    }

    public function messages(): array
    {
        $camposSistema = (array) config('radicacion.campos_sistema', []);
        $campoCorreo = (string) ($camposSistema['correo'] ?? 'correo');
        $campoNombre = (string) ($camposSistema['nombre'] ?? 'nombre_titular');
        $campoCedula = (string) ($camposSistema['cedula'] ?? 'cedula');
        $campoFirma = (string) ($camposSistema['firma'] ?? 'firma');
        $campoTipo = (string) ($camposSistema['tipo_proceso'] ?? 'tipo_proceso');
        $campoArea = (string) ($camposSistema['area'] ?? 'area');

        return [
            'identificador_envio.required' => 'El identificador de envío es obligatorio.',
            'identificador_envio.string' => 'El identificador de envío no es válido.',
            'identificador_envio.max' => 'El identificador de envío es demasiado largo.',
            $campoCorreo.'.required' => 'El correo del titular es obligatorio.',
            $campoCorreo.'.string' => 'El correo del titular no es válido.',
            $campoCorreo.'.email' => 'El correo del titular no es válido.',
            $campoCorreo.'.max' => 'El correo del titular es demasiado largo.',
            $campoNombre.'.required' => 'El nombre del titular es obligatorio.',
            $campoNombre.'.required_without' => 'El nombre del titular es obligatorio.',
            $campoNombre.'.string' => 'El nombre del titular no es válido.',
            $campoNombre.'.max' => 'El nombre del titular es demasiado largo.',
            'nombre_titular.required_without' => 'El nombre del titular es obligatorio.',
            'nombre_titular.string' => 'El nombre del titular no es válido.',
            'nombre_titular.max' => 'El nombre del titular es demasiado largo.',
            $campoCedula.'.required' => 'La cédula del titular es obligatoria.',
            $campoCedula.'.regex' => 'La cédula del titular no es válida.',
            $campoFirma.'.required' => 'La firma es obligatoria.',
            $campoFirma.'.string' => 'La firma no es válida.',
            $campoFirma.'.min' => 'La firma debe tener al menos 3 caracteres.',
            $campoFirma.'.max' => 'La firma es demasiado larga.',
            $campoTipo.'.required' => 'El tipo de proceso es obligatorio.',
            $campoTipo.'.string' => 'El tipo de proceso no es válido.',
            $campoTipo.'.in' => 'El tipo de proceso no es válido.',
            $campoArea.'.string' => 'El área no es válida.',
            $campoArea.'.in' => 'El área no es válida.',
            $campoArea.'.required' => 'El área es obligatoria para conciliación extrajudicial.',
            'archivos.array' => 'Los archivos adjuntos no son válidos.',
            'archivos.max' => 'Se recibieron demasiados archivos adjuntos.',
            'archivos.*.nombre.required' => 'El nombre del archivo es obligatorio.',
            'archivos.*.nombre.string' => 'El nombre del archivo no es válido.',
            'archivos.*.nombre.max' => 'El nombre del archivo es demasiado largo.',
            'archivos.*.tamano.required' => 'El tamaño del archivo es obligatorio.',
            'archivos.*.tamano.integer' => 'El tamaño del archivo no es válido.',
            'archivos.*.tamano.min' => 'El archivo está vacío o su tamaño no es válido.',
            'archivos.*.tamano.max' => 'El archivo supera el tamaño permitido.',
            'archivos.*.tipo.required' => 'El tipo del archivo es obligatorio.',
            'archivos.*.tipo.string' => 'El tipo del archivo no es válido.',
            'archivos.*.tipo.max' => 'El tipo del archivo no es válido.',
            'archivos.*.sha256.required' => 'La huella SHA-256 del archivo es obligatoria.',
            'archivos.*.sha256.string' => 'La huella SHA-256 del archivo no es válida.',
            'archivos.*.sha256.regex' => 'La huella SHA-256 del archivo no es válida.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $campoCedula = (string) config('radicacion.campos_sistema.cedula', 'cedula');
        $cedula = $this->input($campoCedula);

        if (is_string($cedula)) {
            $this->merge([
                $campoCedula => preg_replace('/\D+/', '', $cedula),
            ]);
        }
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'mensaje' => 'Los datos enviados no son válidos.',
            'errores' => $validator->errors(),
        ], 422));
    }
}
