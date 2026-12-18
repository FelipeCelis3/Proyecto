<?php

namespace App\Console\Commands;

use App\Services\SesionAccesoService;
use Illuminate\Console\Command;

class CerrarSesionesVencidas extends Command
{
    protected $signature = 'sesiones:cerrar-vencidas';

    protected $description = 'Cierra las sesiones de acceso sin actividad dentro del tiempo permitido.';

    public function handle(SesionAccesoService $sesiones): int
    {
        $cerradas = $sesiones->cerrarVencidas();

        $this->info("Sesiones cerradas: {$cerradas}");

        return self::SUCCESS;
    }
}
