<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Modulo;
use App\Models\Role;
$m = Modulo::query()->where('slug','firmas')->first();
var_export($m ? $m->only(['id','slug','nombre','activo']) : null);
echo "\n---\n";
foreach (Role::query()->whereIn('slug',['programador','administrador'])->get() as $r){
  $ps = $r->permisos()->whereHas('modulo', fn($q)=>$q->where('slug','firmas'))->pluck('accion')->sort()->values();
  echo $r->slug.' => '.$ps->implode(',')."\n";
}