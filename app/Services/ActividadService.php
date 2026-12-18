<?php

namespace App\Services;

use App\Models\RegistroActividad;
use Illuminate\Http\Request;

class ActividadService
{
    public function registrar(int $usuarioQueActuaId, string $accion, ?int $usuarioAfectadoId = null, ?array $detalle = null, ?Request $request = null): void
    {
        RegistroActividad::query()->create([
            'usuario_que_actua_id' => $usuarioQueActuaId,
            'accion' => $accion,
            'usuario_afectado_id' => $usuarioAfectadoId,
            'detalle' => $detalle,
            'ip' => $request?->ip(),
        ]);
    }
}
