<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            ModuloPermisoSeeder::class,
            PermisosRadicacionesSeeder::class,
            PermisosGestionRadicacionesSeeder::class,
            PermisosNuevosModulosSeeder::class,
            UserSeeder::class,
            OperadorasPruebaSeeder::class,
            RadicacionesPruebaSeeder::class,
        ]);
    }
}
