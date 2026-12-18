<?php

namespace App\Services;

use App\Models\ContadorAsignacion;
use App\Models\User;
use RuntimeException;

class AsignacionOperadorService
{
    public const CONTADOR_GLOBAL = '__firmas__';

    /**
     * Asigna la siguiente operadora activa en la rotación global.
     * Debe llamarse dentro de una transacción.
     */
    public function asignarGlobal(): User
    {
        $contador = ContadorAsignacion::query()
            ->where('grupo', self::CONTADOR_GLOBAL)
            ->lockForUpdate()
            ->first();

        if (! $contador) {
            ContadorAsignacion::query()->firstOrCreate(
                ['grupo' => self::CONTADOR_GLOBAL],
                ['ultimo_orden_asignado' => null, 'ultimo_operador_id' => null]
            );

            $contador = ContadorAsignacion::query()
                ->where('grupo', self::CONTADOR_GLOBAL)
                ->lockForUpdate()
                ->firstOrFail();
        }

        $operadoras = User::query()
            ->where('activo', true)
            ->whereNotNull('orden')
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->orderBy('orden')
            ->get(['id', 'orden']);

        if ($operadoras->isEmpty()) {
            throw new RuntimeException('SIN_OPERADORAS_ACTIVAS');
        }

        $ultimoOrden = $contador->ultimo_orden_asignado;
        $seleccionada = null;

        if ($ultimoOrden !== null) {
            $seleccionada = $operadoras->first(fn (User $op) => (int) $op->orden > (int) $ultimoOrden);
        }

        $seleccionada ??= $operadoras->first();

        $contador->ultimo_orden_asignado = $seleccionada->orden;
        $contador->ultimo_operador_id = $seleccionada->id;
        $contador->save();

        return User::query()->findOrFail($seleccionada->id);
    }

    /**
     * Compatibilidad: asigna por grupo histórico. Ya no se usa en recepción.
     *
     * @deprecated
     */
    public function asignar(string $grupo): User
    {
        return $this->asignarGlobal();
    }
}
