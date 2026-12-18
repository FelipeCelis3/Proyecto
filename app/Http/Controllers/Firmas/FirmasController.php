<?php

namespace App\Http\Controllers\Firmas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Firmas\ActualizarFirmaRequest;
use App\Http\Requests\Firmas\GuardarFirmaRequest;
use App\Models\Firma;
use App\Models\User;
use App\Services\ActividadService;
use App\Services\FirmaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class FirmasController extends Controller
{
    public function __construct(
        protected FirmaService $firmas,
        protected ActividadService $actividad,
    ) {
    }

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $estado = (string) $request->query('activa', '');

        $firmas = Firma::query()
            ->with(['operador:id,nombre,activo', 'operador.rol:id,slug', 'cuentaCliente:id,nombre,correo_acceso,firma_id'])
            ->withCount('radicaciones')
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($q) use ($busqueda) {
                    $q->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhereHas('operador', fn ($o) => $o->where('nombre', 'like', "%{$busqueda}%"))
                        ->orWhereHas('cuentaCliente', fn ($u) => $u->where('correo_acceso', 'like', "%{$busqueda}%"));
                });
            })
            ->when($estado === 'activas', fn ($q) => $q->where('activa', true))
            ->when($estado === 'inactivas', fn ($q) => $q->where('activa', false))
            ->orderByDesc('activa')
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('firmas.index', [
            'firmas' => $firmas,
            'busqueda' => $busqueda,
            'estado' => $estado,
            'totalActivas' => Firma::query()->where('activa', true)->count(),
            'totalInactivas' => Firma::query()->where('activa', false)->count(),
        ]);
    }

    public function create(): View
    {
        return view('firmas.crear', [
            'operadoras' => $this->operadoras(),
        ]);
    }

    public function store(GuardarFirmaRequest $request): RedirectResponse
    {
        try {
            $firma = $this->firmas->crear(
                $request->string('nombre')->toString(),
                $request->filled('operador_id') ? $request->integer('operador_id') : null
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['operador_id' => $this->mensajeError($e)])->withInput();
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withErrors(['nombre' => 'Ya existe una firma con ese nombre.'])->withInput();
        }

        $this->actividad->registrar($request->user()->id, 'firma.creada', null, [
            'firma_id' => $firma->id,
            'nombre' => $firma->nombre,
            'tipo' => $firma->esFija() ? 'fija' : 'rotativa',
            'operador_id' => $firma->operador_id,
        ], $request);

        return redirect()->route('firmas.index')
            ->with('estado', 'La firma se creó correctamente.');
    }

    public function edit(Firma $firma): View
    {
        $firma->load(['operador:id,nombre,activo', 'cuentaCliente:id,nombre,correo_acceso,activo,firma_id']);

        return view('firmas.editar', [
            'firma' => $firma,
            'operadoras' => $this->operadoras(),
        ]);
    }

    public function update(ActualizarFirmaRequest $request, Firma $firma): RedirectResponse
    {
        try {
            $this->firmas->actualizar(
                $firma,
                $request->string('nombre')->toString(),
                $request->filled('operador_id') ? $request->integer('operador_id') : null
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['operador_id' => $this->mensajeError($e)])->withInput();
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withErrors(['nombre' => 'Ya existe una firma con ese nombre.'])->withInput();
        }

        $this->actividad->registrar($request->user()->id, 'firma.actualizada', null, [
            'firma_id' => $firma->id,
            'nombre' => $firma->nombre,
            'tipo' => $firma->esFija() ? 'fija' : 'rotativa',
            'operador_id' => $firma->operador_id,
        ], $request);

        return redirect()->route('firmas.index')
            ->with('estado', 'La firma se actualizó correctamente.');
    }

    public function desactivar(Request $request, Firma $firma): RedirectResponse
    {
        if ($firma->activa) {
            $firma->activa = false;
            $firma->save();

            $this->actividad->registrar($request->user()->id, 'firma.desactivada', null, [
                'firma_id' => $firma->id,
                'nombre' => $firma->nombre,
            ], $request);
        }

        return redirect()->route('firmas.index')
            ->with('estado', 'La firma quedó desactivada. No se eliminó y conserva su historial.');
    }

    private function operadoras()
    {
        return User::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'orden']);
    }

    private function mensajeError(RuntimeException $e): string
    {
        return match ($e->getMessage()) {
            'FIRMA_SIN_OPERADORA_ACTIVA' => 'No hay operadoras activas disponibles para asignar la firma.',
            'FIRMA_INACTIVA' => 'La firma está desactivada.',
            default => 'No fue posible guardar la firma.',
        };
    }
}
