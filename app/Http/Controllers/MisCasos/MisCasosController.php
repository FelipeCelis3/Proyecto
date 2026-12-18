<?php

namespace App\Http\Controllers\MisCasos;

use App\Http\Controllers\Controller;
use App\Http\Requests\MisCasos\SubirDocumentoMisCasoRequest;
use App\Models\Radicacion;
use App\Services\EtapaDocumentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class MisCasosController extends Controller
{
    public function __construct(protected EtapaDocumentoService $documentoService)
    {
    }

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $q = trim((string) $request->query('q', ''));

        $casos = Radicacion::query()
            ->where('operador_id', $usuario->id)
            ->when($q !== '', function ($consulta) use ($q) {
                $texto = '%'.addcslashes($q, '%_\\').'%';
                $consulta->where(function ($sub) use ($texto) {
                    $sub->where('numero', 'like', $texto)
                        ->orWhere('titular_nombre', 'like', $texto)
                        ->orWhere('titular_cedula', 'like', $texto)
                        ->orWhereHas('firma', fn ($f) => $f->where('nombre', 'like', $texto));
                });
            })
            ->with(['firma:id,nombre', 'etapas:id,radicacion_id,numero,nombre,completada_en'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20, [
                'id', 'numero', 'titular_nombre', 'titular_cedula', 'firma_id',
                'estado', 'created_at',
            ], 'pagina')
            ->withQueryString();

        return view('mis_casos.index', [
            'casos' => $casos,
            'q' => $q,
        ]);
    }

    public function show(Request $request, Radicacion $radicacion): View
    {
        $this->asegurarAsignada($request, $radicacion);

        $radicacion->load([
            'usuario:id,nombre,cedula,correo',
            'operador:id,nombre',
            'firma:id,nombre',
            'archivos',
            'etapas.documentos.subidoPor:id,nombre',
        ]);

        return view('mis_casos.show', [
            'radicacion' => $radicacion,
        ]);
    }

    public function subirDocumento(
        SubirDocumentoMisCasoRequest $request,
        Radicacion $radicacion,
        int $etapa
    ): RedirectResponse {
        $this->asegurarAsignada($request, $radicacion);

        try {
            $this->documentoService->subir($radicacion, $etapa, $request->file('documento'), $request->user()->id);
        } catch (RuntimeException $e) {
            $mensaje = match ($e->getMessage()) {
                'PROCESO_FINALIZADO' => 'El proceso ya está finalizado; no se pueden subir más documentos.',
                'SOLO_ETAPA_ACTUAL' => 'Solo se puede subir el documento de la etapa actual.',
                'ETAPA_SIN_PDF' => 'La primera etapa no requiere documento.',
                'ESPERA_NO_CUMPLIDA' => 'Aún no se ha cumplido el tiempo de espera para esta etapa.',
                'PDF_TAMANO_INVALIDO' => 'El PDF supera el tamaño permitido o está vacío.',
                'PDF_TIPO_INVALIDO' => 'El archivo debe ser un PDF válido.',
                default => 'No fue posible guardar el documento de la etapa.',
            };

            return back()->withErrors(['documento' => $mensaje]);
        }

        return back()->with('estado', 'El documento de la etapa se guardó correctamente.');
    }

    private function asegurarAsignada(Request $request, Radicacion $radicacion): void
    {
        if ((int) $radicacion->operador_id !== (int) $request->user()->id) {
            abort(404);
        }
    }
}
