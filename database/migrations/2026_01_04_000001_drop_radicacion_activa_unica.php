<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropUnique('radicaciones_usuario_activa_unica');
            $table->dropColumn('activa_unica');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->unsignedTinyInteger('activa_unica')->nullable()
                ->virtualAs("CASE WHEN estado = 'en_proceso' THEN 1 ELSE NULL END")
                ->after('identificador_envio');
            $table->unique(['usuario_id', 'activa_unica'], 'radicaciones_usuario_activa_unica');
        });
    }
};
