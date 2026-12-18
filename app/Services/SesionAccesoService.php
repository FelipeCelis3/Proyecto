<?php

namespace App\Services;

use App\Models\SesionAcceso;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SesionAccesoService
{
    public function registrarInicio(User $usuario, Request $request, bool $reemplazarAnteriores = true): SesionAcceso
    {
        // Una cuenta mantiene una sola sesión activa: al ingresar de nuevo, la
        // anterior queda cerrada con motivo "reemplazada".
        if ($reemplazarAnteriores) {
            SesionAcceso::query()
                ->where('usuario_id', $usuario->id)
                ->whereNull('salida_en')
                ->update([
                    'salida_en' => now(),
                    'motivo_salida' => SesionAcceso::MOTIVO_REEMPLAZADA,
                    'updated_at' => now(),
                ]);
        }

        return SesionAcceso::query()->create([
            'usuario_id' => $usuario->id,
            'session_id' => $this->sessionId($request),
            'ingreso_en' => now(),
            'ultima_actividad' => now(),
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    public function registrarActividad(User $usuario, Request $request): SesionAcceso
    {
        $sessionId = $this->sessionId($request);
        $ahora = now();

        $sesion = SesionAcceso::query()
            ->where('usuario_id', $usuario->id)
            ->where('session_id', $sessionId)
            ->whereNull('salida_en')
            ->latest('id')
            ->first();

        if (! $sesion) {
            return $this->registrarInicio($usuario, $request, false);
        }

        // Evita una escritura por cada petición: basta con actualizar cada minuto.
        if ($sesion->ultima_actividad->lt($ahora->copy()->subMinute())) {
            $sesion->ultima_actividad = $ahora;
            $sesion->save();
        }

        return $sesion;
    }

    public function cerrar(User $usuario, Request $request, string $motivo = SesionAcceso::MOTIVO_CIERRE_MANUAL): void
    {
        $sessionId = $this->sessionId($request);

        SesionAcceso::query()
            ->where('usuario_id', $usuario->id)
            ->where('session_id', $sessionId)
            ->whereNull('salida_en')
            ->update([
                'salida_en' => now(),
                'motivo_salida' => $motivo,
                'updated_at' => now(),
            ]);
    }

    public function cerrarVencidas(?Carbon $referencia = null): int
    {
        $referencia ??= now();
        $minutos = max(1, (int) config('sesiones.minutos_inactividad', 30));
        $limite = $referencia->copy()->subMinutes($minutos);
        $cerradas = 0;

        SesionAcceso::query()
            ->whereNull('salida_en')
            ->where('ultima_actividad', '<', $limite)
            ->orderBy('id')
            ->chunkById(200, function ($sesiones) use (&$cerradas, $minutos) {
                foreach ($sesiones as $sesion) {
                    $sesion->salida_en = $sesion->ultima_actividad->copy()->addMinutes($minutos);
                    $sesion->motivo_salida = SesionAcceso::MOTIVO_SESION_EXPIRADA;
                    $sesion->save();
                    $cerradas++;
                }
            });

        return $cerradas;
    }

    protected function sessionId(Request $request): ?string
    {
        if (! $request->hasSession()) {
            return null;
        }

        $id = $request->session()->getId();

        return $id !== '' ? mb_substr($id, 0, 100) : null;
    }
}
