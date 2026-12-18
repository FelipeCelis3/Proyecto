<?php

namespace App\Services;

use App\Models\EtapaDocumento;
use App\Models\Radicacion;
use App\Models\RadicacionEtapa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EtapaDocumentoService
{
    /**
     * Guarda una nueva versión del PDF de la etapa y completa la etapa si
     * corresponde. El avance es transaccional y bloquea la radicación.
     *
     * @return array{radicacion:Radicacion,documento:EtapaDocumento,etapa:RadicacionEtapa}
     */
    public function subir(Radicacion $radicacion, int $numeroEtapa, UploadedFile $archivo, ?int $subidoPorId = null, bool $omitirEspera = false): array
    {
        $this->validarArchivo($archivo);

        $resultado = DB::transaction(function () use ($radicacion, $numeroEtapa, $archivo, $subidoPorId, $omitirEspera) {
            /** @var Radicacion $bloqueada */
            $bloqueada = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();

            $etapaActual = $bloqueada->etapas()->whereNull('completada_en')->orderBy('numero')->first();
            if (! $etapaActual) {
                throw new RuntimeException('PROCESO_FINALIZADO');
            }

            if ((int) $etapaActual->numero !== $numeroEtapa) {
                throw new RuntimeException('SOLO_ETAPA_ACTUAL');
            }

            if ((int) $etapaActual->numero === 1) {
                throw new RuntimeException('ETAPA_SIN_PDF');
            }

            if (! $omitirEspera && ! $this->esperaCumplida($bloqueada, $etapaActual)) {
                throw new RuntimeException('ESPERA_NO_CUMPLIDA');
            }

            $version = (int) EtapaDocumento::query()
                ->where('radicacion_etapa_id', $etapaActual->id)
                ->max('version') + 1;

            $contenido = (string) file_get_contents($archivo->getRealPath());
            $ruta = $this->rutaDestino($bloqueada, $etapaActual, $version);
            $disk = (string) config('proceso.documentos.disk', 'local');
            Storage::disk($disk)->put($ruta, $contenido);

            $documento = EtapaDocumento::query()->create([
                'radicacion_etapa_id' => $etapaActual->id,
                'version' => $version,
                'ruta' => $ruta,
                'nombre_original' => $this->nombreOriginal($archivo),
                'tamano' => strlen($contenido),
                'mime' => 'application/pdf',
                'sha256' => hash('sha256', $contenido),
                'subido_por_id' => $subidoPorId,
            ]);

            // Avance: la etapa se completa apenas se guarda el PDF.
            $etapaActual->completada_en = now();
            $etapaActual->save();

            $bloqueada->unsetRelation('etapas');
            $pendientes = $bloqueada->etapas()->whereNull('completada_en')->exists();
            $bloqueada->estado = $pendientes ? Radicacion::ESTADO_EN_PROCESO : Radicacion::ESTADO_FINALIZADO;
            $bloqueada->save();

            return [
                'radicacion' => $bloqueada,
                'documento' => $documento,
                'etapa' => $etapaActual,
            ];
        }, 3);

        return $resultado;
    }

    public function esperaCumplida(Radicacion $radicacion, RadicacionEtapa $etapa): bool
    {
        $configurada = collect((array) config('proceso.etapas', []))
            ->firstWhere('numero', (int) $etapa->numero);

        $dias = $configurada['dias_espera_habiles'] ?? null;
        $dias ??= config('proceso.dias_espera_habiles');
        $dias = max(0, (int) ($dias ?? 0));

        if ($dias <= 0) {
            return true;
        }

        $anterior = $radicacion->etapas()
            ->where('numero', '<', $etapa->numero)
            ->whereNotNull('completada_en')
            ->orderByDesc('numero')
            ->first();

        $inicio = $anterior?->completada_en ?? $radicacion->created_at ?? now();

        return app(FestivoService::class)->diasHabilesEntre($inicio, now()) >= $dias;
    }

    public function descargar(EtapaDocumento $documento, bool $inline = false): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $disk = (string) config('proceso.documentos.disk', 'local');
        $ruta = (string) $documento->ruta;

        if (! Storage::disk($disk)->exists($ruta)) {
            abort(404);
        }

        $nombre = $documento->nombre_original ?: ('etapa-'.$documento->version.'.pdf');

        if ($inline) {
            return Storage::disk($disk)->response($ruta, $nombre, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$nombre.'"',
            ]);
        }

        return Storage::disk($disk)->download($ruta, $nombre, ['Content-Type' => 'application/pdf']);
    }

    protected function validarArchivo(UploadedFile $archivo): void
    {
        $max = max(1, (int) config('proceso.documentos.max_bytes', 20 * 1024 * 1024));
        if ((int) $archivo->getSize() <= 0 || (int) $archivo->getSize() > $max) {
            throw new RuntimeException('PDF_TAMANO_INVALIDO');
        }

        $mime = (string) $archivo->getMimeType();
        $mimes = (array) config('proceso.documentos.mimes', ['application/pdf']);
        if (! in_array($mime, $mimes, true)) {
            throw new RuntimeException('PDF_TIPO_INVALIDO');
        }

        // Verificación de firma real del contenido PDF.
        $inicio = (string) file_get_contents($archivo->getRealPath(), false, null, 0, 5);
        if ($inicio !== '%PDF-') {
            throw new RuntimeException('PDF_TIPO_INVALIDO');
        }
    }

    protected function nombreOriginal(UploadedFile $archivo): string
    {
        $nombre = trim((string) $archivo->getClientOriginalName());

        return $nombre !== '' ? mb_substr($nombre, 0, 255) : 'documento.pdf';
    }

    protected function rutaDestino(Radicacion $radicacion, RadicacionEtapa $etapa, int $version): string
    {
        $carpeta = trim((string) config('proceso.documentos.carpeta', 'radicaciones_etapas'), '/');

        return $carpeta.'/'.$radicacion->id.'/etapa-'.$etapa->numero.'/'.Str::random(40).'-v'.$version.'.pdf';
    }
}
