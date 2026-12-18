<?php

namespace App\Http\Controllers\Festivos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Festivos\GenerarFestivosRequest;
use App\Models\Festivo;
use App\Services\ActividadService;
use App\Services\FestivoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FestivosController extends Controller
{
    public function __construct(
        protected FestivoService $festivos,
        protected ActividadService $actividad,
    ) {
    }

    public function index(Request $request): View
    {
        $anio = (int) $request->query('anio', now()->format('Y'));

        return view('festivos.index', [
            'anio' => $anio,
            'anios' => $this->festivos->aniosConFestivos(),
            'festivos' => Festivo::query()
                ->whereYear('fecha', $anio)
                ->orderBy('fecha')
                ->get(),
        ]);
    }

    public function previsualizar(GenerarFestivosRequest $request): View
    {
        $anio = $request->integer('anio');
        $generados = $this->festivos->generarColombia($anio);

        $existentes = Festivo::query()
            ->whereYear('fecha', $anio)
            ->get()
            ->keyBy(fn (Festivo $festivo) => $festivo->fecha->toDateString());

        return view('festivos.previsualizar', [
            'anio' => $anio,
            'generados' => $generados,
            'existentes' => $existentes,
        ]);
    }

    public function guardar(GenerarFestivosRequest $request): RedirectResponse
    {
        $anio = $request->integer('anio');
        $resultado = $this->festivos->guardarGenerados($anio);

        $this->actividad->registrar($request->user()->id, 'festivos.generados', null, [
            'anio' => $anio,
            'guardados' => $resultado['guardados'],
            'actualizados' => $resultado['actualizados'],
        ], $request);

        return redirect()->route('festivos.index', ['anio' => $anio])
            ->with('estado', "Festivos de Colombia {$anio} guardados: {$resultado['guardados']} nuevos y {$resultado['actualizados']} actualizados.");
    }
}
