<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\PermisosService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Usuarios de prueba (uno por rol) con contraseña temporal.
     * IMPORTANTE: elimine estos usuarios antes de pasar a producción.
     */
    public function run(): void
    {
        $usuarios = [
            [
                'nombre' => 'Usuario de prueba',
                'cedula' => '1000000001',
                'correo' => 'usuario@centro.prueba',
                'slug' => 'usuario',
            ],
            [
                'nombre' => 'Operador de prueba',
                'cedula' => '1000000002',
                'correo' => 'operador@centro.prueba',
                'slug' => 'operador',
            ],
            [
                'nombre' => 'Administrador de prueba',
                'cedula' => '1000000003',
                'correo' => 'administrador@centro.prueba',
                'slug' => 'administrador',
            ],
            [
                'nombre' => 'Programador de prueba',
                'cedula' => '1000000004',
                'correo' => 'programador@centro.prueba',
                'slug' => 'programador',
            ],
        ];

        $permisosService = app(PermisosService::class);

        foreach ($usuarios as $datos) {
            $rol = Role::query()->where('slug', $datos['slug'])->firstOrFail();
            $passwordTemporal = $datos['slug'] === 'programador' ? 'ProgPruebas2026' : 'Temporal123';

            $usuario = User::query()->updateOrCreate(
                ['correo' => $datos['correo']],
                [
                    'nombre' => $datos['nombre'],
                    'cedula' => $datos['cedula'],
                    'password' => Hash::make($passwordTemporal),
                    'rol_id' => $rol->id,
                    'activo' => true,
                    'debe_cambiar_password' => true,
                ]
            );

            $usuario->load('rol');
            $permisosService->copiarPermisosDeRol($usuario);
        }
    }
}

