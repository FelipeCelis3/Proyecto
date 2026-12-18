<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;

$m = Modulo::query()->firstOrCreate(['slug' => 'firmas'], ['nombre' => 'Firmas', 'activo' => true]);
foreach (['ver', 'crear', 'editar'] as $a) {
    Permiso::query()->firstOrCreate(['modulo_id' => $m->id, 'accion' => $a], ['nombre' => ucfirst($a)]);
}

$permisos = $m->permisos()->whereIn('accion', ['ver', 'crear', 'editar'])->pluck('id')->all();

foreach (Role::query()->whereIn('slug', ['programador', 'administrador'])->get() as $r) {
    $r->permisos()->syncWithoutDetaching($permisos);
}

User::query()->whereHas('rol', fn ($q) => $q->whereIn('slug', ['programador', 'administrador']))->each(function (User $u) use ($permisos) {
    $u->permisos()->syncWithoutDetaching($permisos);
    $u->limpiarCachePermisos();
});

echo "OK\n";