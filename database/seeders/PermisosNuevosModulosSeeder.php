<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PermisosNuevosModulosSeeder extends Seeder
{
    public function run(): void
    {
        $rolAdministrador = Role::query()->where('slug', 'administrador')->first();
        $rolOperador = Role::query()->where('slug', 'operador')->first();

        if (! $rolAdministrador) {
            return;
        }

        $asignaciones = [
            'firmas' => ['ver', 'crear', 'editar'],
            'historial_accesos' => ['ver'],
        ];

        foreach ($asignaciones as $slug => $acciones) {
            $modulo = Modulo::query()->where('slug', $slug)->first();

            if (! $modulo) {
                continue;
            }

            $permisos = $modulo->permisos()
                ->whereIn('accion', $acciones)
                ->pluck('id')
                ->all();

            if (empty($permisos)) {
                continue;
            }

            $rolAdministrador->permisos()->syncWithoutDetaching($permisos);

            User::query()
                ->whereHas('rol', fn ($q) => $q->where('slug', 'administrador'))
                ->each(function (User $usuario) use ($permisos) {
                    $usuario->permisos()->syncWithoutDetaching($permisos);
                    $usuario->limpiarCachePermisos();
                });
        }

        $moduloMisCasos = Modulo::query()->where('slug', 'mis_casos')->first();

        if ($moduloMisCasos && $rolOperador) {
            $permisosOperador = $moduloMisCasos->permisos()
                ->whereIn('accion', ['ver', 'editar'])
                ->pluck('id')
                ->all();

            if (! empty($permisosOperador)) {
                $rolOperador->permisos()->syncWithoutDetaching($permisosOperador);

                User::query()
                    ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
                    ->each(function (User $usuario) use ($permisosOperador) {
                        $usuario->permisos()->syncWithoutDetaching($permisosOperador);
                        $usuario->limpiarCachePermisos();
                    });
            }
        }
    }
}
