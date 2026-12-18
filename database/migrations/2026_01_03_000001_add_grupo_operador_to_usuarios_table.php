<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('grupo_atencion', 50)->nullable()->after('activo');
            $table->unsignedSmallInteger('orden_grupo')->nullable()->after('grupo_atencion');
            $table->index('grupo_atencion');
            $table->unique(['grupo_atencion', 'orden_grupo'], 'usuarios_grupo_orden_unico');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique('usuarios_grupo_orden_unico');
            $table->dropIndex(['grupo_atencion']);
            $table->dropColumn(['grupo_atencion', 'orden_grupo']);
        });
    }
};
