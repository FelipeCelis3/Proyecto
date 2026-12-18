<?php

namespace App\Services;

use App\Models\EtapaDocumento;
use App\Models\Radicacion;
use App\Models\RadicacionArchivo;
use App\Models\RadicacionCambio;
use App\Models\RadicacionEtapa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Acciones internas restringidas al rol programador: papelera, avance manual
 * de etapas, retroceso de etapas y retirada de PDFs. Todo queda registrado.
 */
class RadicacionProgramadorService
{
    public function __construct(
        protected ActividadService $actividadService,
        protected EtapaDocumentoService $documentoService,
    ) {
    }

    public function eliminar(Radicacion $radicacion, string $nota, User $actor): Radicacion
    {
        return DB::transaction(function () use ($radicacion, $nota, $actor) {
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();

            if ($rad->trashed()) {
                return $rad;
            }

            $rad->eliminada_por_id = $actor->id;
            $rad->motivo_eliminacion = $nota;
            $rad->save();
            $rad->delete();

            $this->registrarCambio($rad, 'eliminada', null, 'En papelera', $actor, $nota);
            $this->actividadService->registrar(
                $actor->id,
                'radicacion.eliminada',
                $rad->usuario_id,
                ['radicacion_id' => $rad->id, 'numero' => $rad->numero, 'nota' => $nota],
                request()
            );

            return $rad;
        }, 3);
    }

    public function restaurar(int $radicacionId, string $nota, User $actor): Radicacion
    {
        return DB::transaction(function () use ($radicacionId, $nota, $actor) {
            $rad = Radicacion::onlyTrashed()
                ->whereKey($radicacionId)
                ->lockForUpdate()
                ->firstOrFail();

            $rad->eliminada_por_id = null;
            $rad->motivo_eliminacion = null;
            $rad->restore();
            $rad->refresh();

            $this->registrarCambio($rad, 'restaurada', 'En papelera', 'Activa', $actor, $nota);
            $this->actividadService->registrar(
                $actor->id,
                'radicacion.restaurada',
                $rad->usuario_id,
                ['radicacion_id' => $rad->id, 'numero' => $rad->numero, 'nota' => $nota],
                request()
            );

            return $rad;
        }, 3);
    }

    /**
     * El programador puede completar la etapa actual sin esperar días hábiles
     * y con o sin PDF. Si adjunta PDF, se guarda como una versión más.
     */
    public function avanzarEtapa(Radicacion $radicacion, ?UploadedFile $archivo, string $nota, User $actor): Radicacion
    {
        return DB::transaction(function () use ($radicacion, $archivo, $nota, $actor) {
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();
            $etapa = $rad->etapas()->whereNull('completada_en')->orderBy('numero')->first();

            if (! $etapa) {
                throw new RuntimeException('PROCESO_FINALIZADO');
            }

            $numeroEtapa = (int) $etapa->numero;

            if ($archivo !== null) {
                $this->documentoService->subir($rad, $numeroEtapa, $archivo, $actor->id, true);
            } else {
                $etapa->completada_en = now();
                $etapa->save();

                $rad->unsetRelation('etapas');
                $pendientes = $rad->etapas()->whereNull('completada_en')->exists();
                $rad->estado = $pendientes ? Radicacion::ESTADO_EN_PROCESO : Radicacion::ESTADO_FINALIZADO;
                $rad->save();
            }

            $rad->refresh();

            $this->registrarCambio($rad, 'etapa_avanzada', (string) $numeroEtapa, 'Completada', $actor, $nota);
            $this->actividadService->registrar(
                $actor->id,
                'radicacion.etapa_avanzada_programador',
                $rad->usuario_id,
                [
                    'radicacion_id' => $rad->id,
                    'numero' => $rad->numero,
                    'etapa' => $numeroEtapa,
                    'con_pdf' => $archivo !== null,
                    'nota' => $nota,
                ],
                request()
            );

            return $rad;
        }, 3);
    }

    /**
     * Devuelve la última etapa completada (y las posteriores) a pendientes,
     * sin quitar ningún PDF.
     */
    public function volverEtapa(Radicacion $radicacion, string $nota, User $actor): Radicacion
    {
        return DB::transaction(function () use ($radicacion, $nota, $actor) {
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();
            $etapa = $rad->etapas()
                ->whereNotNull('completada_en')
                ->where('numero', '>=', 2)
                ->orderByDesc('numero')
                ->first();

            if (! $etapa) {
                throw new RuntimeException('NO_HAY_ETAPAS_PARA_DEVOLVER');
            }

            $numeroEtapa = (int) $etapa->numero;

            RadicacionEtapa::query()
                ->where('radicacion_id', $rad->id)
                ->where('numero', '>=', $numeroEtapa)
                ->update(['completada_en' => null]);

            $rad->unsetRelation('etapas');
            $rad->estado = Radicacion::ESTADO_EN_PROCESO;
            $rad->save();
            $rad->refresh();

            $this->registrarCambio($rad, 'etapa_devuelta', (string) $numeroEtapa, 'Pendiente', $actor, $nota);
            $this->actividadService->registrar(
                $actor->id,
                'radicacion.etapa_devuelta_programador',
                $rad->usuario_id,
                [
                    'radicacion_id' => $rad->id,
                    'numero' => $rad->numero,
                    'etapa' => $numeroEtapa,
                    'nota' => $nota,
                ],
                request()
            );

            return $rad;
        }, 3);
    }

    /**
     * Quita una versión de PDF de una etapa. Si era la última versión de esa
     * etapa, la etapa y las posteriores vuelven a pendientes.
     */
    public function quitarDocumento(EtapaDocumento $documento, string $nota, User $actor): void
    {
        $ruta = (string) $documento->ruta;
        $id = (int) $documento->id;

        DB::transaction(function () use ($id, $nota, $actor) {
            $doc = EtapaDocumento::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $etapa = RadicacionEtapa::query()->whereKey($doc->radicacion_etapa_id)->lockForUpdate()->firstOrFail();
            $rad = Radicacion::query()->whereKey($etapa->radicacion_id)->lockForUpdate()->firstOrFail();

            $numeroEtapa = (int) $etapa->numero;
            $version = (int) $doc->version;
            $doc->delete();

            $this->registrarCambio($rad, 'pdf_quitado_etapa_'.$numeroEtapa, 'Versión '.$version, 'Quitado', $actor, $nota);

            $quedan = EtapaDocumento::query()->where('radicacion_etapa_id', $etapa->id)->exists();
            $revertida = false;

            if (! $quedan && $numeroEtapa > 1 && $etapa->completada_en !== null) {
                RadicacionEtapa::query()
                    ->where('radicacion_id', $rad->id)
                    ->where('numero', '>=', $numeroEtapa)
                    ->update(['completada_en' => null]);

                $rad->unsetRelation('etapas');
                $rad->estado = Radicacion::ESTADO_EN_PROCESO;
                $rad->save();

                $this->registrarCambio($rad, 'etapa_devuelta', (string) $numeroEtapa, 'Pendiente', $actor, $nota);
                $revertida = true;
            }

            $this->actividadService->registrar(
                $actor->id,
                'radicacion.pdf_etapa_quitado_programador',
                $rad->usuario_id,
                [
                    'radicacion_id' => $rad->id,
                    'numero' => $rad->numero,
                    'etapa' => $numeroEtapa,
                    'version' => $version,
                    'etapa_revertida' => $revertida,
                    'nota' => $nota,
                ],
                request()
            );
        }, 3);

        if ($ruta !== '') {
            Storage::disk((string) config('proceso.documentos.disk', 'local'))->delete($ruta);
        }
    }

    public function quitarArchivo(RadicacionArchivo $archivo, string $nota, User $actor): void
    {
        $radicacionId = (int) $archivo->radicacion_id;
        $ruta = (string) $archivo->ruta;
        $id = (int) $archivo->id;

        DB::transaction(function () use ($id, $radicacionId, $nota, $actor) {
            $archivoModel = RadicacionArchivo::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $rad = Radicacion::query()->whereKey($radicacionId)->lockForUpdate()->firstOrFail();
            $archivoModel->delete();

            $this->registrarCambio($rad, 'archivo_quitado', $archivoModel->nombre_original, 'Quitado', $actor, $nota);

            $this->actividadService->registrar(
                $actor->id,
                'radicacion.archivo_quitado_programador',
                $rad->usuario_id,
                [
                    'radicacion_id' => $rad->id,
                    'numero' => $rad->numero,
                    'archivo' => $archivoModel->nombre_original,
                    'nota' => $nota,
                ],
                request()
            );
        }, 3);

        if ($ruta !== '') {
            Storage::disk(RadicacionArchivoService::DISCO)->delete($ruta);
        }
    }

    private function registrarCambio(
        Radicacion $radicacion,
        string $campo,
        ?string $anterior,
        ?string $nuevo,
        User $actor,
        ?string $motivo = null
    ): void {
        RadicacionCambio::query()->create([
            'radicacion_id' => $radicacion->id,
            'campo' => $campo,
            'valor_anterior' => $anterior,
            'valor_nuevo' => $nuevo,
            'motivo' => $motivo,
            'registrado_por' => $actor->id,
        ]);
    }
}
