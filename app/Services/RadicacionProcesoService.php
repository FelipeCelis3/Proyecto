<?php

namespace App\Services;

use App\Models\Radicacion;
use App\Models\RadicacionEtapa;
use Illuminate\Support\Carbon;
use RuntimeException;

class RadicacionProcesoService
{
    public function __construct(protected FestivoService $festivos)
    {
    }

    /**
     * Crea las cinco etapas. La primera queda completada en la fecha de la
     * radicación y la segunda queda como etapa actual.
     */
    public function inicializar(Radicacion $radicacion, ?Carbon $momento = null): void
    {
        $momento ??= $radicacion->created_at ?? now();

        foreach ((array) config('proceso.etapas', []) as $indice => $etapa) {
            $numero = (int) ($etapa['numero'] ?? ($indice + 1));

            RadicacionEtapa::query()->firstOrCreate(
                ['radicacion_id' => $radicacion->id, 'numero' => $numero],
                [
                    'clave' => (string) ($etapa['clave'] ?? 'etapa_'.$numero),
                    'nombre' => (string) ($etapa['nombre'] ?? 'Etapa '.$numero),
                    'completada_en' => $numero === 1 ? $momento : null,
                ]
            );
        }

        $this->sincronizarEstado($radicacion);
    }

    public function etapaActual(Radicacion $radicacion): ?RadicacionEtapa
    {
        return $radicacion->etapas()
            ->whereNull('completada_en')
            ->orderBy('numero')
            ->first();
    }

    public function puedeAvanzar(Radicacion $radicacion): bool
    {
        $etapa = $this->etapaActual($radicacion);

        if ($etapa === null) {
            return false;
        }

        $espera = $this->diasEspera($etapa);
        if ($espera <= 0) {
            return true;
        }

        $inicio = $this->inicioEtapa($radicacion, $etapa);

        return $this->festivos->diasHabilesEntre($inicio, now()) >= $espera;
    }

    /**
     * Completa la etapa actual y devuelve la siguiente. Si ya no queda
     * ninguna pendiente, el proceso queda finalizado.
     *
     * A partir de la etapa 2 el avance solo ocurre al subir el PDF de la
     * etapa (ver EtapaDocumentoService). Este método no puede saltarse esa
     * regla: si la etapa exige PDF lanza una excepción.
     */
    public function avanzar(Radicacion $radicacion, ?Carbon $momento = null): ?RadicacionEtapa
    {
        $etapa = $this->etapaActual($radicacion);

        if ($etapa === null) {
            return null;
        }

        if ($this->requierePdf($etapa)) {
            throw new RuntimeException('ETAPA_REQUIERE_PDF');
        }

        $etapa->completada_en = $momento ?? now();
        $etapa->save();

        $this->sincronizarEstado($radicacion);
        $radicacion->unsetRelation('etapas');

        return $this->etapaActual($radicacion);
    }

    public function requierePdf(RadicacionEtapa $etapa): bool
    {
        $etapas = (array) config('proceso.etapas', []);
        $configurada = collect($etapas)->firstWhere('numero', (int) $etapa->numero);

        return (bool) ($configurada['requiere_pdf'] ?? ((int) $etapa->numero > 1));
    }

    public function sincronizarEstado(Radicacion $radicacion): void
    {
        $pendientes = $radicacion->etapas()->whereNull('completada_en')->exists();
        $nuevoEstado = $pendientes ? Radicacion::ESTADO_EN_PROCESO : Radicacion::ESTADO_FINALIZADO;

        if ($radicacion->estado !== $nuevoEstado) {
            $radicacion->estado = $nuevoEstado;
            $radicacion->save();
        }
    }

    protected function diasEspera(RadicacionEtapa $etapa): int
    {
        $etapas = (array) config('proceso.etapas', []);
        $configurada = collect($etapas)->firstWhere('numero', $etapa->numero);

        $dias = $configurada['dias_espera_habiles'] ?? null;
        $dias ??= config('proceso.dias_espera_habiles');

        return max(0, (int) ($dias ?? 0));
    }

    protected function inicioEtapa(Radicacion $radicacion, RadicacionEtapa $etapa): Carbon
    {
        if ((int) $etapa->numero === 1) {
            return ($radicacion->created_at ?? now())->copy();
        }

        $anterior = $radicacion->etapas()
            ->where('numero', '<', $etapa->numero)
            ->whereNotNull('completada_en')
            ->orderByDesc('numero')
            ->first();

        return ($anterior?->completada_en ?? $radicacion->created_at ?? now())->copy();
    }
}
