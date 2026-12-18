<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['nombre' => 'Usuario', 'slug' => 'usuario'],
            ['nombre' => 'Operador', 'slug' => 'operador'],
            ['nombre' => 'Administrador', 'slug' => 'administrador'],
            ['nombre' => 'Programador', 'slug' => 'programador'],
        ];

        foreach ($roles as $rol) {
            Role::query()->updateOrCreate(['slug' => $rol['slug']], $rol);
        }
    }
}
