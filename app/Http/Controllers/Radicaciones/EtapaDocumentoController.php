<?php

namespace App\Http\Controllers\Radicaciones;

use App\Http\Controllers\Controller;
use App\Models\EtapaDocumento;
use App\Models\Radicacion;
use App\Services\ClaveDocumentosService;
use App\Services\EtapaDocumentoService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EtapaDocumentoController extends Controller
{
    public function __construct(protected EtapaDocumentoService $documentoService)
    {
    }

    public function usuario(Request $request, Radicacion $radicacion, EtapaDocumento $documento, ClaveDocumentosService $claves): StreamedResponse
    {
        $this->asegurarPertenencia($radicacion, $documento);

        $radicacion->loadMissing('etapas');
        $etapaCinco = $radicacion->etapas->where('numero', 5)->first();
        if (! $etapaCinco || $etapaCinco->completada_en === null) {
            abort(404);
        }

        if (! $claves->accesoPermitido($request, $radicacion)) {
            abort(403);
        }

        return $this->documentoService->descargar($documento, $request->boolean('inline'));
    }

    public function gestion(Radicacion $radicacion, EtapaDocumento $documento): StreamedResponse
    {
        $this->asegurarPertenencia($radicacion, $documento);

        return $this->documentoService->descargar($documento);
    }

    public function misCasos(Request $request, Radicacion $radicacion, EtapaDocumento $documento): StreamedResponse
    {
        if ((int) $radicacion->operador_id !== (int) $request->user()->id) {
            abort(404);
        }

        $this->asegurarPertenencia($radicacion, $documento);

        return $this->documentoService->descargar($documento);
    }

    private function asegurarPertenencia(Radicacion $radicacion, EtapaDocumento $documento): void
    {
        if ((int) $documento->etapa?->radicacion_id !== (int) $radicacion->id) {
            abort(404);
        }
    }
}
