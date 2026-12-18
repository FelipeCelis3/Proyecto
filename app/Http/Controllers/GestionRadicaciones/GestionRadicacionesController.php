<?php

namespace App\Http\Controllers\GestionRadicaciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\GestionRadicaciones\AccionProgramadorRadicacionRequest;
use App\Http\Requests\GestionRadicaciones\ActualizarRadicacionRequest;
use App\Http\Requests\GestionRadicaciones\AvanzarEtapaProgramadorRequest;
use App\Http\Requests\GestionRadicaciones\AsignarLoteRadicacionesRequest;
use App\Http\Requests\GestionRadicaciones\AsignarRadicacionRequest;
use App\Http\Requests\GestionRadicaciones\MarcarRevisadaRequest;
use App\Http\Requests\GestionRadicaciones\RegistrarMovimientoRadicacionRequest;
use App\Http\Requests\GestionRadicaciones\SubirDocumentoEtapaRequest;
use App\Models\EtapaDocumento;
use App\Models\Firma;
use App\Models\Pago;
use App\Models\RadicacionArchivo;
use App\Models\Radicacion;
use App\Models\RadicacionCambio;
use App\Models\User;
use App\Services\ClaveDocumentosService;
use App\Services\EtapaDocumentoService;
use App\Services\RadicacionGestionService;
use App\Services\RadicacionProgramadorService;
use RuntimeException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GestionRadicacionesController extends Controller
{
    public function __construct(
        protected RadicacionGestionService $gestionService,
        protected EtapaDocumentoService $documentoService,
        protected RadicacionProgramadorService $programadorService,
    ) {
    }

    public function index(Request $request): View
    {
        $filtros = $this->filtros($request);
        $consulta = $this->consultaFiltrada($filtros);

        $orden = $filtros['orden'];
        if ($orden === 'saldo') {
            $consulta->orderByDesc('saldo');
        } else {
            $consulta->orderByDesc('created_at')->orderByDesc('id');
        }

        $radicaciones = (clone $consulta)->paginate(20)->withQueryString();

        $contadores = [
            'total' => (clone $consulta)->count(),
            'en_proceso' => (clone $consulta)->where('estado', Radicacion::ESTADO_EN_PROCESO)->count(),
            'finalizadas' => (clone $consulta)->where('estado', Radicacion::ESTADO_FINALIZADO)->count(),
            'con_saldo_pendiente' => (clone $consulta)->whereNotNull('valor_total')->where('saldo', '>', 0)->count(),
            'por_revisar' => (clone $consulta)->whereNotNull('revisar_misma_cedula_otra_firma')->whereNull('revisada_en')->count(),
            'sin_asignar' => (clone $consulta)->whereNull('operador_id')->count(),
        ];

        return view('gestion.radicaciones.index', [
            'radicaciones' => $radicaciones,
            'contadores' => $contadores,
            'filtros' => $filtros,
            'firmas' => $this->firmas(),
            'etapasFiltro' => $this->etapasFiltro(),
            'operadoras' => $this->operadoras(),
            'asesores' => $this->asesores(),
            'tiposProceso' => $this->tiposProceso(),
            'areas' => $this->areas(),
            'firmasPorOperadora' => $this->firmasPorOperadora(),
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Firma>> */
    private function firmasPorOperadora()
    {
        return Firma::query()
            ->whereNotNull('operador_id')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'activa', 'operador_id'])
            ->groupBy('operador_id');
    }

    public function papelera(Request $request): View
    {
        $radicaciones = Radicacion::onlyTrashed()
            ->with([
                'usuario:id,nombre,cedula,correo',
                'operador:id,nombre',
                'firma:id,nombre',
                'eliminadaPor:id,nombre',
            ])
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('gestion.radicaciones.papelera', [
            'radicaciones' => $radicaciones,
        ]);
    }

    public function show(Request $request, Radicacion $radicacion): View
    {
        $radicacion->load([
            'usuario:id,nombre,cedula,correo',
            'operador:id,nombre',
            'asesor:id,nombre',
            'firma:id,nombre',
            'firma.cuentaCliente:id,nombre,firma_id',
            'archivos',
            'etapas.documentos.subidoPor:id,nombre',
            'revisadaPor:id,nombre',
        ]);

        $movimientos = Pago::query()
            ->where('radicacion_id', $radicacion->id)
            ->with('registradoPor:id,nombre')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'movimientos')
            ->withQueryString();

        $cambios = RadicacionCambio::query()
            ->where('radicacion_id', $radicacion->id)
            ->with('registradoPor:id,nombre')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'cambios')
            ->withQueryString();

        $resumenDeuda = DB::table('radicaciones')
            ->where('usuario_id', $radicacion->usuario_id)
            ->selectRaw('COALESCE(SUM(GREATEST(saldo, 0)), 0) AS deuda, SUM(CASE WHEN valor_total IS NULL THEN 1 ELSE 0 END) AS sin_valor')
            ->first();

        $otras = Radicacion::query()
            ->where('usuario_id', $radicacion->usuario_id)
            ->where('id', '!=', $radicacion->id)
            ->with('etapas')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'numero', 'estado', 'created_at']);

        return view('gestion.radicaciones.show', [
            'claveDocumentos' => app(ClaveDocumentosService::class)->claveActual($radicacion),
            'radicacion' => $radicacion,
            'movimientos' => $movimientos,
            'cambios' => $cambios,
            'deudaTotal' => (float) ($resumenDeuda->deuda ?? 0),
            'conValorPorDefinir' => (int) ($resumenDeuda->sin_valor ?? 0) > 0,
            'otrasRadicaciones' => $otras,
            'asesores' => $this->asesores(),
            'tiposProceso' => $this->tiposProceso(),
            'areas' => $this->areas(),
            'tokenEnvio' => Str::random(40),
        ]);
    }

    public function subirDocumento(
        SubirDocumentoEtapaRequest $request,
        Radicacion $radicacion,
        int $etapa
    ): RedirectResponse {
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

    public function marcarRevisada(MarcarRevisadaRequest $request, Radicacion $radicacion): RedirectResponse
    {
        $this->gestionService->marcarRevisada($radicacion, (string) $request->validated('nota'), $request->user());

        return back()->with('estado', 'La radicación se marcó como revisada.');
    }

    public function storeMovimiento(RegistrarMovimientoRadicacionRequest $request, Radicacion $radicacion): RedirectResponse
    {
        $this->gestionService->registrarMovimiento($radicacion, $request->validated(), $request->user());

        return back()->with('estado', 'El movimiento se registró correctamente.');
    }

    public function update(ActualizarRadicacionRequest $request, Radicacion $radicacion): RedirectResponse
    {
        $this->gestionService->editar($radicacion, $request->validated(), $request->user());

        return back()->with('estado', 'Los datos de la radicación se actualizaron correctamente.');
    }

    public function asignar(AsignarRadicacionRequest $request, Radicacion $radicacion): RedirectResponse
    {
        try {
            $this->gestionService->asignarOperadorAsesor($radicacion, $request->validated(), $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('estado', 'Asignación guardada.');
    }

    public function asignarLote(AsignarLoteRadicacionesRequest $request): RedirectResponse
    {
        $ids = array_values(array_unique(array_map('intval', (array) $request->validated('radicacion_ids'))));
        $datos = $request->validated();
        $ok = 0;
        foreach ($ids as $id) {
            $rad = Radicacion::query()->find($id);
            if (! $rad) {
                continue;
            }
            try {
                $this->gestionService->asignarOperadorAsesor($rad, $datos, $request->user());
                $ok++;
            } catch (ValidationException $e) {
                return back()->withErrors($e->errors())->withInput();
            }
        }

        return back()->with('estado', "Se asignaron {$ok} radicación(es).");
    }

    public function eliminar(AccionProgramadorRadicacionRequest $request, Radicacion $radicacion): RedirectResponse
    {
        $this->programadorService->eliminar($radicacion, (string) $request->validated('nota'), $request->user());

        return redirect()->route('gestion_radicaciones.index')
            ->with('estado', 'La radicación se movió a la papelera.');
    }

    public function restaurar(AccionProgramadorRadicacionRequest $request, int $radicacion): RedirectResponse
    {
        $restaurada = $this->programadorService->restaurar(
            $radicacion,
            (string) $request->validated('nota'),
            $request->user()
        );

        return redirect()->route('gestion_radicaciones.show', $restaurada)
            ->with('estado', 'La radicación se restauró correctamente.');
    }

    public function avanzarEtapa(AvanzarEtapaProgramadorRequest $request, Radicacion $radicacion): RedirectResponse
    {
        try {
            $this->programadorService->avanzarEtapa(
                $radicacion,
                $request->file('documento'),
                (string) $request->validated('nota'),
                $request->user()
            );
        } catch (RuntimeException $e) {
            $mensaje = $e->getMessage() === 'PROCESO_FINALIZADO'
                ? 'El proceso ya está finalizado; no hay etapas pendientes.'
                : 'No fue posible avanzar la etapa.';

            return back()->withErrors(['nota' => $mensaje])->withInput();
        }

        return back()->with('estado', 'La etapa se avanzó correctamente.');
    }

    public function generarClaveDocumentos(Request $request, Radicacion $radicacion, ClaveDocumentosService $claves): RedirectResponse
    {
        $clave = $claves->generar($radicacion, $request->user(), $request);

        return back()->with('clave_generada', $clave);
    }

    public function quitarClaveDocumentos(Request $request, Radicacion $radicacion, ClaveDocumentosService $claves): RedirectResponse
    {
        $claves->quitar($radicacion, $request->user(), $request);

        return back()->with('estado', 'La clave de los documentos se quitó. El enlace ya no pide clave.');
    }

    public function volverEtapa(AccionProgramadorRadicacionRequest $request, Radicacion $radicacion): RedirectResponse
    {
        try {
            $this->programadorService->volverEtapa(
                $radicacion,
                (string) $request->validated('nota'),
                $request->user()
            );
        } catch (RuntimeException $e) {
            $mensaje = $e->getMessage() === 'NO_HAY_ETAPAS_PARA_DEVOLVER'
                ? 'No hay etapas completadas para devolver.'
                : 'No fue posible devolver la etapa.';

            return back()->withErrors(['nota' => $mensaje])->withInput();
        }

        return back()->with('estado', 'La etapa se devolvió correctamente.');
    }

    public function quitarDocumento(
        AccionProgramadorRadicacionRequest $request,
        Radicacion $radicacion,
        EtapaDocumento $documento
    ): RedirectResponse {
        if ((int) $documento->etapa?->radicacion_id !== (int) $radicacion->id) {
            abort(404);
        }

        $this->programadorService->quitarDocumento($documento, (string) $request->validated('nota'), $request->user());

        return back()->with('estado', 'El PDF se quitó correctamente.');
    }

    public function quitarArchivo(
        AccionProgramadorRadicacionRequest $request,
        Radicacion $radicacion,
        RadicacionArchivo $archivo
    ): RedirectResponse {
        if ((int) $archivo->radicacion_id !== (int) $radicacion->id) {
            abort(404);
        }

        $this->programadorService->quitarArchivo($archivo, (string) $request->validated('nota'), $request->user());

        return back()->with('estado', 'El archivo se quitó correctamente.');
    }

    /** @return array<string,mixed> */
    private function filtros(Request $request): array
    {
        $estadosPago = ['definir', 'pendiente', 'pagado'];
        $orden = (string) $request->query('orden', '');
        $etapa = (string) $request->query('etapa', '');
        $etapasValidas = array_map(
            fn (array $etapa) => (string) ($etapa['numero'] ?? ''),
            (array) config('proceso.etapas', [])
        );

        return [
            'q' => trim((string) $request->query('q', '')),
            'estado' => (string) $request->query('estado', ''),
            'estado_pago' => in_array($request->query('estado_pago'), $estadosPago, true) ? (string) $request->query('estado_pago') : '',
            'firma_id' => (int) $request->query('firma_id', 0) ?: null,
            'etapa' => $etapa === 'finalizado' || in_array($etapa, $etapasValidas, true) ? $etapa : '',
            'operador_id' => (int) $request->query('operador_id', 0) ?: null,
            'asesor_id' => (int) $request->query('asesor_id', 0) ?: null,
            'tipo_proceso' => (string) $request->query('tipo_proceso', ''),
            'area' => (string) $request->query('area', ''),
            'revisar' => in_array($request->query('revisar'), ['1', '0'], true) ? (string) $request->query('revisar') : '',
            'sin_asignar' => $request->query('sin_asignar') === '1',
            'vista' => in_array($request->query('vista'), ['sin_operadora', 'con_operadora'], true) ? (string) $request->query('vista') : 'todas',
            'orden' => $orden === 'saldo' ? 'saldo' : 'fecha',
        ];
    }

    /** @param array<string,mixed> $filtros */
    private function consultaFiltrada(array $filtros)
    {
        $consulta = Radicacion::query()
            ->select([
                'id', 'numero', 'usuario_id', 'operador_id', 'asesor_id', 'firma_id',
                'estado', 'tipo_proceso', 'area',
                'titular_nombre', 'titular_cedula', 'titular_correo', 'titular_celular',
                'abogado_nombre',
                'revisar_misma_cedula_otra_firma', 'revisada_en',
                'valor_total', 'total_pagado', 'saldo', 'created_at',
            ])
            ->with([
                'usuario:id,nombre,cedula,correo',
                'operador:id,nombre',
                'asesor:id,nombre',
                'firma:id,nombre',
                'etapas:id,radicacion_id,numero,nombre,completada_en',
            ]);

        if ($filtros['q'] !== '') {
            $texto = '%'.addcslashes($filtros['q'], '%_\\').'%';
            $consulta->where(function ($q) use ($texto) {
                $q->where('numero', 'like', $texto)
                    ->orWhere('titular_nombre', 'like', $texto)
                    ->orWhere('titular_cedula', 'like', $texto)
                    ->orWhereHas('usuario', function ($u) use ($texto) {
                        $u->where('nombre', 'like', $texto)
                            ->orWhere('correo', 'like', $texto)
                            ->orWhere('cedula', 'like', $texto);
                    })
                    ->orWhereHas('firma', fn ($f) => $f->where('nombre', 'like', $texto));
            });
        }

        if (in_array($filtros['estado'], [Radicacion::ESTADO_EN_PROCESO, Radicacion::ESTADO_FINALIZADO], true)) {
            $consulta->where('estado', $filtros['estado']);
        }

        if ($filtros['estado_pago'] === 'definir') {
            $consulta->whereNull('valor_total');
        } elseif ($filtros['estado_pago'] === 'pendiente') {
            $consulta->whereNotNull('valor_total')->where('saldo', '>', 0);
        } elseif ($filtros['estado_pago'] === 'pagado') {
            $consulta->whereNotNull('valor_total')->where('saldo', '<=', 0);
        }

        if ($filtros['firma_id'] !== null) {
            $consulta->where('firma_id', $filtros['firma_id']);
        }

        if ($filtros['etapa'] === 'finalizado') {
            $consulta->whereHas('etapas')
                ->whereDoesntHave('etapas', fn ($q) => $q->whereNull('completada_en'));
        } elseif ($filtros['etapa'] !== '') {
            $numero = (int) $filtros['etapa'];
            $consulta->whereHas('etapas', fn ($q) => $q->where('numero', $numero)->whereNull('completada_en'))
                ->whereDoesntHave('etapas', fn ($q) => $q->where('numero', '<', $numero)->whereNull('completada_en'));
        }

        if (! empty($filtros['sin_asignar']) || $filtros['vista'] === 'sin_operadora') {
            $consulta->whereNull('operador_id');
        }
        if ($filtros['vista'] === 'con_operadora') {
            $consulta->whereNotNull('operador_id');
        }
        if ($filtros['operador_id'] !== null) {
            $consulta->where('operador_id', $filtros['operador_id']);
        }
        if ($filtros['asesor_id'] !== null) {
            $consulta->where('asesor_id', $filtros['asesor_id']);
        }
        if ($filtros['tipo_proceso'] !== '') {
            $consulta->where('tipo_proceso', $filtros['tipo_proceso']);
        }
        if ($filtros['area'] !== '') {
            $consulta->where('area', $filtros['area']);
        }
        if ($filtros['revisar'] === '1') {
            $consulta->whereNotNull('revisar_misma_cedula_otra_firma')->whereNull('revisada_en');
        } elseif ($filtros['revisar'] === '0') {
            $consulta->where(function ($q) {
                $q->whereNull('revisar_misma_cedula_otra_firma')->orWhereNotNull('revisada_en');
            });
        }

        return $consulta;
    }

    /** @return \Illuminate\Support\Collection<int,User> */
    private function operadoras()
    {
        return User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'orden']);
    }

    /** @return \Illuminate\Support\Collection<int,Firma> */
    private function firmas()
    {
        return Firma::query()
            ->orderByDesc('activa')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'activa']);
    }

    /** @return \Illuminate\Support\Collection<int,User> */
    private function asesores()
    {
        return User::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'administrador'))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    /** @return array<string,string> */
    private function etapasFiltro(): array
    {
        $etapas = collect((array) config('proceso.etapas', []))
            ->mapWithKeys(fn (array $etapa) => [
                (string) ($etapa['numero'] ?? '') => (string) ($etapa['nombre'] ?? ''),
            ])
            ->all();

        $etapas['finalizado'] = 'Finalizado';

        return $etapas;
    }

    /** @return array<string,string> */
    private function tiposProceso(): array
    {
        return (array) config('radicacion.tipos_proceso', []);
    }

    /** @return array<string,string> */
    private function areas(): array
    {
        return (array) config('radicacion.areas', []);
    }

    private function mensajeMoverFirma(RuntimeException $e): string
    {
        return match ($e->getMessage()) {
            'FIRMA_DESTINO_INACTIVA' => 'La firma de destino está inactiva.',
            'FIRMA_MISMA' => 'La radicación ya pertenece a esa firma.',
            'FIRMA_SIN_CUENTA' => 'La firma de destino no tiene una cuenta de acceso válida.',
            default => 'No fue posible mover la radicación de firma.',
        };
    }
}
