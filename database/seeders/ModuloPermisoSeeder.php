<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Permiso;
use Illuminate\Database\Seeder;

class ModuloPermisoSeeder extends Seeder
{
    public function run(): void
    {
        $accionesPorDefecto = ['ver', 'crear', 'editar', 'borrar'];

        foreach (config('modulos', []) as $datos) {
            $modulo = Modulo::query()->updateOrCreate(
                ['slug' => $datos['slug']],
                [
                    'nombre' => $datos['nombre'],
                    'activo' => $datos['activo'] ?? true,
                ]
            );

            $acciones = $datos['acciones'] ?? $accionesPorDefecto;

            foreach ($acciones as $accion) {
                Permiso::query()->updateOrCreate([
                    'modulo_id' => $modulo->id,
                    'accion' => $accion,
                ]);
            }
        }
    }
}
