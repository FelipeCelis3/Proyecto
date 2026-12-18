<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PermisosRadicacionesSeeder extends Seeder
{
    public function run(): void
    {
        $modulo = Modulo::query()->where('slug', 'radicaciones')->first();
        if (! $modulo) {
            return;
        }

        $permisoVer = $modulo->permisos()->where('accion', 'ver')->first();
        if (! $permisoVer) {
            return;
        }

        $rolUsuario = Role::query()->where('slug', 'usuario')->first();
        if ($rolUsuario) {
            $rolUsuario->permisos()->syncWithoutDetaching([$permisoVer->id]);
        }

        User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))
            ->each(function (User $usuario) use ($permisoVer) {
                $usuario->permisos()->syncWithoutDetaching([$permisoVer->id]);
                $usuario->limpiarCachePermisos();
            });
    }
}
