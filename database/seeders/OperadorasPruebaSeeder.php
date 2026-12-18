<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\PermisosService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Operadoras de prueba para la rotación global de firmas.
 * IMPORTANTE: elimine estas cuentas antes de pasar a producción.
 */
class OperadorasPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $rolOperador = Role::query()->where('slug', 'operador')->firstOrFail();
        $permisosService = app(PermisosService::class);

        for ($orden = 1; $orden <= 3; $orden++) {
            $correo = "operadora{$orden}@centro.prueba";
            $usuario = User::query()->updateOrCreate(
                ['correo' => $correo],
                [
                    'nombre' => "Operadora {$orden}",
                    'cedula' => '200000000'.$orden,
                    'password' => Hash::make('Temporal123'),
                    'rol_id' => $rolOperador->id,
                    'activo' => true,
                    'orden' => $orden,
                    'debe_cambiar_password' => true,
                ]
            );
            $usuario->load('rol');
            $permisosService->copiarPermisosDeRol($usuario);
        }
    }
}
