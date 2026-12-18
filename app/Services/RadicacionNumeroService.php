<?php

namespace App\Services;

use App\Models\ContadorRadicacion;

class RadicacionNumeroService
{
    /**
     * Genera el siguiente número consecutivo de radicación por año.
     * Debe llamarse dentro de una transacción.
     */
    public function generar(?int $anio = null): string
    {
        $anio = $anio ?? (int) now()->format('Y');

        $contador = ContadorRadicacion::query()
            ->where('anio', $anio)
            ->lockForUpdate()
            ->first();

        if (! $contador) {
            ContadorRadicacion::query()->create([
                'anio' => $anio,
                'ultimo_consecutivo' => 0,
            ]);
            $contador = ContadorRadicacion::query()
                ->where('anio', $anio)
                ->lockForUpdate()
                ->firstOrFail();
        }

        $contador->ultimo_consecutivo = (int) $contador->ultimo_consecutivo + 1;
        $contador->save();

        return sprintf('RAD-%d-%06d', $anio, $contador->ultimo_consecutivo);
    }
}
