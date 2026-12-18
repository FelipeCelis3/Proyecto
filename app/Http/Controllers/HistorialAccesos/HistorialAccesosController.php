<?php

namespace App\Http\Controllers\HistorialAccesos;

use App\Http\Controllers\Controller;
use App\Models\SesionAcceso;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistorialAccesosController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'estado' => in_array($request->query('estado'), ['abierta', 'cerrada'], true)
                ? (string) $request->query('estado')
                : '',
            'desde' => $this->fechaValida($request->query('desde')),
            'hasta' => $this->fechaValida($request->query('hasta')),
        ];

        $sesiones = SesionAcceso::query()
            ->with('usuario:id,nombre,cedula,correo')
            ->when($filtros['q'] !== '', function ($query) use ($filtros) {
                $texto = '%'.addcslashes($filtros['q'], '%_\\').'%';
                $query->whereHas('usuario', function ($u) use ($texto) {
                    $u->where('nombre', 'like', $texto)
                        ->orWhere('correo', 'like', $texto)
                        ->orWhere('cedula', 'like', $texto);
                });
            })
            ->when($filtros['estado'] === 'abierta', fn ($q) => $q->whereNull('salida_en'))
            ->when($filtros['estado'] === 'cerrada', fn ($q) => $q->whereNotNull('salida_en'))
            ->when($filtros['desde'] !== null, fn ($q) => $q->whereDate('ingreso_en', '>=', $filtros['desde']))
            ->when($filtros['hasta'] !== null, fn ($q) => $q->whereDate('ingreso_en', '<=', $filtros['hasta']))
            ->orderByDesc('ingreso_en')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('historial-accesos.index', [
            'sesiones' => $sesiones,
            'filtros' => $filtros,
        ]);
    }

    private function fechaValida(mixed $fecha): ?string
    {
        if (! is_string($fecha) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return null;
        }

        [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));

        return checkdate($mes, $dia, $anio) ? $fecha : null;
    }
}
