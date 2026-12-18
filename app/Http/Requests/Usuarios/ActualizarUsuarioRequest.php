<?php

namespace App\Http\Requests\Usuarios;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tienePermiso('usuarios', 'editar') ?? false;
    }

    public function rules(): array
    {
        /** @var User $usuario */
        $usuario = $this->route('usuario');
        $rolId = $this->input('rol_id');
        $rol = $rolId ? Role::query()->find($rolId) : null;
        $esOperador = $rol?->slug === 'operador';
        $esCliente = $rol?->slug === 'usuario';

        return [
            'nombre' => ['required', 'string', 'max:255'],
            'cedula' => [
                'required',
                'string',
                'regex:/^[0-9]{5,20}$/',
                Rule::unique('usuarios', 'cedula')->ignore($usuario->id),
            ],
            'correo' => array_filter([
                'required', 'string', 'email', 'max:255',
                $esCliente ? null : Rule::unique('usuarios', 'correo')->ignore($usuario->id),
            ]),
            'rol_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'activo' => ['required', 'boolean'],
            'reemplazar_permisos' => ['nullable', 'boolean'],
            'orden' => $esOperador
                ? ['nullable', 'integer', 'min:1', 'max:32767']
                : ['nullable'],
            'firma_id' => $esCliente
                ? ['required', 'integer', Rule::exists('firmas', 'id'), Rule::unique('usuarios', 'firma_id')->ignore($usuario->id)]
                : ['nullable'],
            'correo_acceso' => $esCliente
                ? ['nullable', 'string', 'email', 'max:255', Rule::unique('usuarios', 'correo_acceso')->ignore($usuario->id), function (string $atributo, mixed $valor, \Closure $fallar) {
                    if ($valor && User::query()->where('correo', $valor)->whereHas('rol', fn ($q) => $q->where('slug', '!=', 'usuario'))->exists()) {
                        $fallar('Ese correo ya lo usa el personal del centro.');
                    }
                }]
                : ['nullable'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rolId = $this->input('rol_id');
        $rol = $rolId ? Role::query()->find($rolId) : null;
        $esOperador = $rol?->slug === 'operador';

        $this->merge([
            'cedula' => preg_replace('/\D+/', '', (string) $this->input('cedula')),
            'correo_acceso' => $this->filled('correo_acceso') ? mb_strtolower(trim((string) $this->input('correo_acceso'))) : null,
            'activo' => $this->boolean('activo'),
            'reemplazar_permisos' => $this->boolean('reemplazar_permisos', true),
            'orden' => $esOperador && $this->input('orden') !== null && $this->input('orden') !== ''
                ? (int) $this->input('orden')
                : null,
        ]);
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre.',
            'cedula.required' => 'Escribe la cédula.',
            'cedula.regex' => 'La cédula debe tener entre 5 y 20 números.',
            'cedula.unique' => 'Ya existe un usuario con esta cédula.',
            'correo.required' => 'Escribe el correo electrónico.',
            'correo.email' => 'Revisa el formato del correo, por ejemplo nombre@correo.com.',
            'correo.unique' => 'Este correo ya está registrado.',
            'rol_id.required' => 'Selecciona un rol.',
            'rol_id.exists' => 'El rol seleccionado no es válido.',
            'activo.required' => 'Selecciona el estado del usuario.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden debe ser mayor o igual a 1.',
            'firma_id.required' => 'Selecciona la firma del cliente.',
            'firma_id.exists' => 'La firma no existe.',
            'firma_id.unique' => 'Esa firma ya tiene una cuenta de cliente.',
            'correo_acceso.email' => 'Revisa el formato del correo de acceso.',
            'correo_acceso.unique' => 'Ese correo de acceso ya está en uso.',
        ];
    }
}
