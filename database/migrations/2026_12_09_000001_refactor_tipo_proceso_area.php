<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            // Nuevo campo area (reemplaza area_tramite con valores nuevos)
            $table->string('area', 60)->nullable()->after('tipo_proceso');
        });

        // Migrar datos existentes
        // tipo_tramite insolencia -> tipo_proceso NULL (Sin definir)
        DB::table('radicaciones')->where('tipo_tramite', 'insolvencia')->update(['tipo_proceso' => null]);

        // conciliacion_extrajudicial se conserva en tipo_proceso
        DB::table('radicaciones')->where('tipo_tramite', 'conciliacion_extrajudicial')->update([
            'tipo_proceso' => 'conciliacion_extrajudicial',
        ]);

        // Mapear area_tramite -> area
        DB::table('radicaciones')->where('area_tramite', 'penal')->update(['area' => 'penal']);
        DB::table('radicaciones')->where('area_tramite', 'familiar')->update(['area' => 'familia']);
        DB::table('radicaciones')->where('area_tramite', 'judicial')->update(['area' => null]);
        // Si tipo_proceso no es conciliacion_extrajudicial, area debe ser null
        DB::table('radicaciones')->where(function ($q) {
            $q->whereNull('tipo_proceso')->orWhere('tipo_proceso', '!=', 'conciliacion_extrajudicial');
        })->update(['area' => null]);

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex('radicaciones_tipo_tramite_index');
            $table->dropIndex('radicaciones_area_tramite_index');
            $table->dropColumn(['tipo_tramite', 'area_tramite']);
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('tipo_tramite', 60)->nullable()->after('tipo_proceso');
            $table->string('area_tramite', 60)->nullable()->after('tipo_tramite');
            $table->index('tipo_tramite', 'radicaciones_tipo_tramite_index');
            $table->index('area_tramite', 'radicaciones_area_tramite_index');
        });

        // Reverse best-effort
        DB::table('radicaciones')->where('tipo_proceso', 'conciliacion_extrajudicial')->update(['tipo_tramite' => 'conciliacion_extrajudicial']);
        DB::table('radicaciones')->whereNull('tipo_proceso')->update(['tipo_tramite' => 'insolvencia']);
        DB::table('radicaciones')->where('area', 'penal')->update(['area_tramite' => 'penal']);
        DB::table('radicaciones')->where('area', 'familia')->update(['area_tramite' => 'familiar']);

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropColumn('area');
        });
    }
};
