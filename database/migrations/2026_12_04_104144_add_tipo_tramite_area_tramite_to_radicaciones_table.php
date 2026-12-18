<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('tipo_tramite', 60)->nullable()->after('tipo_proceso');
            $table->string('area_tramite', 60)->nullable()->after('tipo_tramite');

            $table->index('tipo_tramite', 'radicaciones_tipo_tramite_index');
            $table->index('area_tramite', 'radicaciones_area_tramite_index');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex('radicaciones_tipo_tramite_index');
            $table->dropIndex('radicaciones_area_tramite_index');
            $table->dropColumn(['tipo_tramite', 'area_tramite']);
        });
    }
};
