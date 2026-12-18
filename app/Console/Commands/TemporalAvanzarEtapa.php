<?php

namespace App\Console\Commands;

use App\Models\Radicacion;
use App\Services\EtapaDocumentoService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * TEMPORAL: simula la subida del PDF de la etapa actual para avanzar la línea
 * del tiempo sin esperar. Usa el mismo servicio que la aplicación, por lo que
 * respeta las reglas de etapa actual, espera cumplida y validación de PDF.
 * Eliminar en producción.
 */
class TemporalAvanzarEtapa extends Command
{
    protected $signature = 'radicaciones:avanzar-etapa
        {radicacion : ID o número de radicación}
        {--todas : Completa todas las etapas pendientes}';

    protected $description = '[TEMPORAL] Simula la subida del PDF de la etapa actual (o de todas con --todas).';

    public function handle(EtapaDocumentoService $documentos): int
    {
        $radicacion = $this->buscar((string) $this->argument('radicacion'));

        if (! $radicacion) {
            $this->error('No se encontró la radicación indicada.');

            return self::FAILURE;
        }

        if ($radicacion->etapaActual() === null) {
            $this->info('La radicación ya tiene todas las etapas completas.');

            return self::SUCCESS;
        }

        $veces = $this->option('todas') ? 10 : 1;

        for ($i = 0; $i < $veces; $i++) {
            $actual = $radicacion->etapaActual();
            if ($actual === null) {
                break;
            }

            try {
                $documentos->subir($radicacion, (int) $actual->numero, $this->pdfTemporal($actual->numero));
            } catch (RuntimeException $e) {
                $this->error($this->mensajeError($e->getMessage()));

                return self::FAILURE;
            }

            $radicacion->unsetRelation('etapas');
            $this->line("PDF cargado y etapa completada: {$actual->nombre}");

            $siguiente = $radicacion->etapaActual();
            if ($siguiente === null) {
                $this->info('Proceso finalizado: todas las etapas están completas.');
                break;
            }

            $this->line("Etapa actual: {$siguiente->nombre}");
        }

        return self::SUCCESS;
    }

    /**
     * Genera un PDF mínimo válido en un archivo temporal y lo envuelve como
     * archivo subido para reutilizar el servicio real.
     */
    protected function pdfTemporal(int $numeroEtapa): UploadedFile
    {
        $contenido = "%PDF-1.4\n"
            ."1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            ."2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\n"
            ."trailer<</Root 1 0 R>>\n%%EOF";

        $ruta = tempnam(sys_get_temp_dir(), 'etapa_'.$numeroEtapa.'_');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, 'etapa-'.$numeroEtapa.'.pdf', 'application/pdf', null, true);
    }

    protected function mensajeError(string $codigo): string
    {
        return match ($codigo) {
            'ESPERA_NO_CUMPLIDA' => 'Aún no se ha cumplido la espera de esta etapa.',
            'PDF_TAMANO_INVALIDO' => 'El PDF temporal supera el tamaño permitido.',
            'PDF_TIPO_INVALIDO' => 'El PDF temporal no es válido.',
            default => 'No fue posible simular la subida: '.$codigo,
        };
    }

    protected function buscar(string $valor): ?Radicacion
    {
        $consulta = Radicacion::query();

        if (ctype_digit($valor)) {
            $radicacion = (clone $consulta)->whereKey((int) $valor)->first();
            if ($radicacion) {
                return $radicacion;
            }
        }

        return $consulta->where('numero', $valor)->first();
    }
}
