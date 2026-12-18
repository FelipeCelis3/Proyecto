<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex(['grupo']);
            $table->dropColumn('grupo');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropIndex(['grupo_atencion']);
            $table->dropColumn(['grupo_atencion', 'orden_grupo']);
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('grupo', 50)->nullable();
            $table->index('grupo');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('grupo_atencion', 50)->nullable();
            $table->unsignedSmallInteger('orden_grupo')->nullable();
            $table->index('grupo_atencion');
        });
    }
};
