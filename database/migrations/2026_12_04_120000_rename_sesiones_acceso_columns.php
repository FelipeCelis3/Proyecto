<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('inicio_at', 'ingreso_en');
        });

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('ultima_actividad_at', 'ultima_actividad');
        });

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('fin_at', 'salida_en');
        });

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('motivo_cierre', 'motivo_salida');
        });

        // Normaliza los motivos históricos a los valores de la especificación.
        DB::table('sesiones_acceso')
            ->where('motivo_salida', 'manual')
            ->update(['motivo_salida' => 'cierre_manual']);

        DB::table('sesiones_acceso')
            ->where('motivo_salida', 'expirada')
            ->update(['motivo_salida' => 'sesion_expirada']);
    }

    public function down(): void
    {
        DB::table('sesiones_acceso')
            ->where('motivo_salida', 'cierre_manual')
            ->update(['motivo_salida' => 'manual']);

        DB::table('sesiones_acceso')
            ->where('motivo_salida', 'sesion_expirada')
            ->update(['motivo_salida' => 'expirada']);

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('ingreso_en', 'inicio_at');
        });

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('ultima_actividad', 'ultima_actividad_at');
        });

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('salida_en', 'fin_at');
        });

        Schema::table('sesiones_acceso', function (Blueprint $table) {
            $table->renameColumn('motivo_salida', 'motivo_cierre');
        });
    }
};
