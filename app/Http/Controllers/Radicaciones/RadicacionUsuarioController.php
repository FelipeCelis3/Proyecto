<?php

namespace App\Http\Controllers\Radicaciones;

use App\Http\Controllers\Controller;
use App\Models\Radicacion;
use App\Services\ClaveDocumentosService;
use App\Services\RadicacionProcesoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RadicacionUsuarioController extends Controller
{
    public function __construct(protected RadicacionProcesoService $procesoService)
    {
    }

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $usuario->load('firma');

        $base = Radicacion::query()
            ->where('firma_id', $usuario->firma_id ?? 0)
            ->with([
                'etapas' => fn ($q) => $q->orderBy('numero')->with(['documentos' => fn ($d) => $d->orderByDesc('version')->with('subidoPor:id,nombre')]),
            ])
            ->orderByDesc('id');

        $historial = (clone $base)->paginate(10)->withQueryString();

        $seleccionada = null;
        if ($request->filled('radicacion')) {
            $seleccionada = (clone $base)->find($request->integer('radicacion'));
        }

        if (! $seleccionada) {
            $seleccionada = $historial->first();
        }

        $resumen = DB::table('radicaciones')
            ->where('firma_id', $usuario->firma_id ?? 0)
            ->selectRaw('COALESCE(SUM(GREATEST(saldo, 0)), 0) AS deuda, SUM(CASE WHEN valor_total IS NULL THEN 1 ELSE 0 END) AS sin_valor')
            ->first();

        $deudaTotal = (float) ($resumen->deuda ?? 0);
        $conValorPorDefinir = (int) ($resumen->sin_valor ?? 0) > 0;

        if ($seleccionada) {
            $seleccionada->loadMissing(['archivos', 'operador', 'asesor', 'usuario:id,nombre,cedula']);
        }

        $sesionActual = $usuario->sesionesAcceso()
            ->where('session_id', $request->session()->getId())
            ->first();

        return view('radicaciones.index', compact(
            'usuario',
            'historial',
            'seleccionada',
            'deudaTotal',
            'conValorPorDefinir',
            'sesionActual',
        ));
    }

    public function show(Request $request, Radicacion $radicacion): View
    {
        $this->autorizarPropietario($request, $radicacion);

        return $this->index($request->merge(['radicacion' => $radicacion->id]));
    }

    public function desbloquearDocumentos(Request $request, Radicacion $radicacion, ClaveDocumentosService $claves): RedirectResponse
    {
        $request->validate([
            'clave' => ['required', 'string', 'max:50'],
        ], [
            'clave.required' => 'Escribe la clave.',
        ]);

        if (! $claves->verificar($radicacion, (string) $request->input('clave'))) {
            return back()->withErrors(['clave' => 'La clave no es correcta.']);
        }

        $claves->desbloquear($request, $radicacion);

        return redirect()->route('radicaciones.documentos_proceso', $radicacion);
    }

    public function documentosProceso(Request $request, Radicacion $radicacion, ClaveDocumentosService $claves): View
    {
        $radicacion->loadMissing([
            'etapas' => fn ($q) => $q->orderBy('numero')->with([
                'documentos' => fn ($d) => $d->orderBy('created_at')->orderBy('id')->with('subidoPor:id,nombre'),
            ]),
        ]);

        $documentosPorEtapa = [];
        foreach ($radicacion->etapas as $etapa) {
            if ($etapa->numero <= 1) {
                continue;
            }
            foreach ($etapa->documentos as $doc) {
                $documentosPorEtapa[] = ['etapa' => $etapa, 'documento' => $doc];
            }
        }

        usort($documentosPorEtapa, function (array $a, array $b): int {
            $ta = $a['documento']->created_at?->getTimestamp() ?? 0;
            $tb = $b['documento']->created_at?->getTimestamp() ?? 0;
            if ($ta === $tb) {
                return ((int) ($a['documento']->id ?? 0)) <=> ((int) ($b['documento']->id ?? 0));
            }

            return $ta <=> $tb;
        });

        $puedeVer = $radicacion->etapas->where('numero', 5)->first()?->completada_en !== null;

        if ($puedeVer && ! $claves->accesoPermitido($request, $radicacion)) {
            return view('radicaciones.documentos_clave', compact('radicacion'));
        }

        return view('radicaciones.documentos_proceso', compact('radicacion', 'documentosPorEtapa', 'puedeVer'));
    }

    protected function autorizarPropietario(Request $request, Radicacion $radicacion): void
    {
        $usuario = $request->user();
        if ($usuario->firma_id === null || (int) $radicacion->firma_id !== (int) $usuario->firma_id) {
            abort(403);
        }
    }
}
