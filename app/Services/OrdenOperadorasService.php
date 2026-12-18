<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrdenOperadorasService
{
    public function siguienteOrden(): int
    {
        return (int) User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->max('orden') + 1;
    }

    /**
     * Deja el orden de las operadoras en 1..N conservando el orden relativo
     * actual. Se usa después de crear o editar una operadora.
     */
    public function renumerar(): void
    {
        DB::transaction(function () {
            $ids = User::query()
                ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
                ->orderByRaw('orden IS NULL')
                ->orderBy('orden')
                ->orderBy('id')
                ->pluck('id');

            // La columna es única: se limpia primero para evitar choques.
            User::query()->whereIn('id', $ids)->update(['orden' => null]);

            foreach ($ids as $indice => $id) {
                User::query()->whereKey($id)->update(['orden' => $indice + 1]);
            }
        });
    }
}
