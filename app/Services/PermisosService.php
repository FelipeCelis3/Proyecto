<?php

namespace App\Services;

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

class PermisosService
{
    public const ACCIONES = ['ver', 'crear', 'editar', 'borrar'];

    public function copiarPermisosDeRol(User $usuario): void
    {
        if ($usuario->esProgramador()) {
            $usuario->permisos()->sync([]);
            $usuario->limpiarCachePermisos();
            return;
        }

        $ids = $usuario->rol?->permisos()->pluck('permisos.id')->all() ?? [];
        $ids = $this->filtrarPermisosAsignables($usuario, $ids);
        $usuario->permisos()->sync($ids);
        $usuario->limpiarCachePermisos();
    }

    public function reemplazarPermisosPorRol(User $usuario, Role $rol): void
    {
        if ($rol->slug === 'programador') {
            $usuario->permisos()->sync([]);
            $usuario->limpiarCachePermisos();
            return;
        }

        $ids = $rol->permisos()->pluck('permisos.id')->all();
        $ids = $this->filtrarPermisosAsignablesParaRol($rol, $ids);
        $usuario->permisos()->sync($ids);
        $usuario->limpiarCachePermisos();
    }

    public function sincronizarPermisosUsuario(User $usuario, array $permisoIds): void
    {
        if ($usuario->esProgramador()) {
            $usuario->permisos()->sync([]);
            $usuario->limpiarCachePermisos();
            return;
        }

        $ids = $this->filtrarPermisosAsignables($usuario, $permisoIds);
        $usuario->permisos()->sync($ids);
        $usuario->limpiarCachePermisos();
    }

    public function filtrarPermisosAsignables(User $usuario, array $permisoIds): array
    {
        if ($usuario->esProgramador()) {
            return [];
        }

        return $this->filtrarPermisosAsignablesParaRol($usuario->rol, $permisoIds);
    }

    public function filtrarPermisosAsignablesParaRol(?Role $rol, array $permisoIds): array
    {
        if (empty($permisoIds)) {
            return [];
        }

        $slugRol = $rol?->slug;
        $rolesConGestion = ['administrador', 'programador'];

        return Permiso::query()
            ->whereIn('id', $permisoIds)
            ->with('modulo:id,slug')
            ->get()
            ->filter(function (Permiso $permiso) use ($slugRol, $rolesConGestion) {
                $slugModulo = $permiso->modulo?->slug;

                if ($slugModulo === 'usuarios') {
                    return $slugRol === 'programador';
                }

                if ($slugModulo === 'gestion_radicaciones') {
                    return in_array($slugRol, $rolesConGestion, true);
                }

                return true;
            })
            ->pluck('id')
            ->all();
    }

    public function modulosConPermisos(): Collection
    {
        return Modulo::query()
            ->where('activo', true)
            ->with(['permisos' => fn ($q) => $q->orderByRaw("FIELD(accion, 'ver','crear','editar','borrar')")])
            ->orderBy('nombre')
            ->get();
    }

    public function esUltimoProgramadorActivo(User $usuario): bool
    {
        if (! $usuario->esProgramador() || ! $usuario->activo) {
            return false;
        }

        $otros = User::query()
            ->where('id', '!=', $usuario->id)
            ->where('activo', true)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'programador'))
            ->count();

        return $otros === 0;
    }

    public function generarContrasenaTemporal(int $longitud = 12): string
    {
        $mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $minus = 'abcdefghijkmnopqrstuvwxyz';
        $nums = '23456789';
        $todos = $mayus.$minus.$nums;

        $password = [
            $mayus[random_int(0, strlen($mayus) - 1)],
            $minus[random_int(0, strlen($minus) - 1)],
            $nums[random_int(0, strlen($nums) - 1)],
        ];

        for ($i = count($password); $i < $longitud; $i++) {
            $password[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        shuffle($password);

        return implode('', $password);
    }
}
