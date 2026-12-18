<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PermisosGestionRadicacionesSeeder extends Seeder
{
    public function run(): void
    {
        $modulo = Modulo::query()->where('slug', 'gestion_radicaciones')->first();
        $rolAdministrador = Role::query()->where('slug', 'administrador')->first();

        if (! $modulo || ! $rolAdministrador) {
            return;
        }

        $permisos = $modulo->permisos()
            ->whereIn('accion', ['ver', 'crear', 'editar'])
            ->pluck('id')
            ->all();

        if (empty($permisos)) {
            return;
        }

        $rolAdministrador->permisos()->syncWithoutDetaching($permisos);

        User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', 'administrador'))
            ->each(function (User $usuario) use ($permisos) {
                $usuario->permisos()->syncWithoutDetaching($permisos);
                $usuario->limpiarCachePermisos();
            });
    }
}
