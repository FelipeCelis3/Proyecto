<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Actualiza los nombres de las etapas ya creadas para que coincidan con
     * config/proceso.php. Las claves internas y los números no cambian.
     */
    public function up(): void
    {
        $nombres = [
            2 => 'Designación por parte del Centro de Conciliación',
            3 => 'Aceptación del cargo por parte del operador',
            4 => 'Auto admisoria',
        ];

        foreach ($nombres as $numero => $nombre) {
            DB::table('radicacion_etapas')
                ->where('numero', $numero)
                ->update([
                    'nombre' => $nombre,
                    'updated_at' => Carbon::now(),
                ]);
        }
    }

    public function down(): void
    {
        $nombres = [
            2 => 'Revisión de requisitos',
            3 => 'Citación a audiencia',
            4 => 'Audiencia de conciliación',
        ];

        foreach ($nombres as $numero => $nombre) {
            DB::table('radicacion_etapas')
                ->where('numero', $numero)
                ->update([
                    'nombre' => $nombre,
                    'updated_at' => Carbon::now(),
                ]);
        }
    }
};
