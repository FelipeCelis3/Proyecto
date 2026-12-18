<?php

namespace App\Services;

use App\Models\Festivo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FestivoService
{
    /** @var array<string,bool>|null */
    protected ?array $cacheFestivos = null;

    public function esFestivo(Carbon $fecha): bool
    {
        $clave = $fecha->toDateString();

        if ($this->cacheFestivos === null) {
            $this->cacheFestivos = Festivo::query()
                ->pluck('fecha')
                ->mapWithKeys(fn ($f) => [Carbon::parse($f)->toDateString() => true])
                ->all();
        }

        return isset($this->cacheFestivos[$clave]);
    }

    public function esHabil(Carbon $fecha): bool
    {
        return ! $fecha->isWeekend() && ! $this->esFestivo($fecha);
    }

    /**
     * Días hábiles transcurridos entre dos fechas (sin contar el día inicial).
     */
    public function diasHabilesEntre(Carbon $desde, Carbon $hasta): int
    {
        if ($hasta->lte($desde)) {
            return 0;
        }

        $dias = 0;
        $cursor = $desde->copy()->startOfDay();
        $limite = $hasta->copy()->startOfDay();

        while ($cursor->lt($limite)) {
            $cursor->addDay();
            if ($this->esHabil($cursor)) {
                $dias++;
            }
        }

        return $dias;
    }

    public function sumarDiasHabiles(Carbon $desde, int $dias): Carbon
    {
        $cursor = $desde->copy();
        $agregados = 0;

        while ($agregados < max(0, $dias)) {
            $cursor->addDay();
            if ($this->esHabil($cursor)) {
                $agregados++;
            }
        }

        return $cursor;
    }

    /**
     * Genera los festivos de Colombia para un año. No guarda nada.
     *
     * @return array<int,array{fecha:string,nombre:string}>
     */
    public function generarColombia(int $anio): array
    {
        $festivos = [];

        $fijos = [
            [$anio.'-01-01', 'Año Nuevo'],
            [$anio.'-05-01', 'Día del Trabajo'],
            [$anio.'-07-20', 'Día de la Independencia'],
            [$anio.'-08-07', 'Batalla de Boyacá'],
            [$anio.'-12-08', 'Inmaculada Concepción'],
            [$anio.'-12-25', 'Navidad'],
        ];

        foreach ($fijos as [$fecha, $nombre]) {
            $festivos[Carbon::parse($fecha)->toDateString()] = $nombre;
        }

        // Festivos que la Ley Emiliani traslada al lunes siguiente.
        $trasladables = [
            [$anio.'-01-06', 'Día de los Reyes Magos'],
            [$anio.'-03-19', 'Día de San José'],
            [$anio.'-06-29', 'San Pedro y San Pablo'],
            [$anio.'-08-15', 'Asunción de la Virgen'],
            [$anio.'-10-12', 'Día de la Raza'],
            [$anio.'-11-01', 'Todos los Santos'],
            [$anio.'-11-11', 'Independencia de Cartagena'],
        ];

        foreach ($trasladables as [$fecha, $nombre]) {
            $lunes = $this->siguienteLunes(Carbon::parse($fecha));
            $festivos[$lunes->toDateString()] = $nombre;
        }

        $pascua = $this->domingoPascua($anio);

        $relativos = [
            [-3, 'Jueves Santo'],
            [-2, 'Viernes Santo'],
            [39, 'Ascensión del Señor'],
            [60, 'Corpus Christi'],
            [68, 'Sagrado Corazón de Jesús'],
        ];

        foreach ($relativos as [$dias, $nombre]) {
            $fecha = $pascua->copy()->addDays($dias);

            if (in_array($dias, [39, 60, 68], true)) {
                $fecha = $this->siguienteLunes($fecha);
            }

            $festivos[$fecha->toDateString()] = $nombre;
        }

        ksort($festivos);

        return collect($festivos)
            ->map(fn (string $nombre, string $fecha) => ['fecha' => $fecha, 'nombre' => $nombre])
            ->values()
            ->all();
    }

    /**
     * @return array{guardados:int,actualizados:int}
     */
    public function guardarGenerados(int $anio): array
    {
        $guardados = 0;
        $actualizados = 0;

        foreach ($this->generarColombia($anio) as $festivo) {
            $registro = Festivo::query()->updateOrCreate(
                ['fecha' => $festivo['fecha']],
                ['nombre' => $festivo['nombre']]
            );

            if ($registro->wasRecentlyCreated) {
                $guardados++;
            } else {
                $actualizados++;
            }
        }

        $this->cacheFestivos = null;

        return ['guardados' => $guardados, 'actualizados' => $actualizados];
    }

    public function aniosConFestivos(): Collection
    {
        return Festivo::query()
            ->selectRaw('YEAR(fecha) AS anio, COUNT(*) AS total')
            ->groupByRaw('YEAR(fecha)')
            ->orderByDesc('anio')
            ->get();
    }

    protected function siguienteLunes(Carbon $fecha): Carbon
    {
        $fecha = $fecha->copy()->startOfDay();

        if ($fecha->dayOfWeek === Carbon::MONDAY) {
            return $fecha;
        }

        return $fecha->next(Carbon::MONDAY);
    }

    protected function domingoPascua(int $anio): Carbon
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($anio, $mes, $dia)->startOfDay();
    }
}
