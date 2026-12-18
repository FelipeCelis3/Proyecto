<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('cedula', 30)->nullable()->after('nombre');
            $table->unsignedSmallInteger('orden')->nullable()->after('activo');

            $table->index('cedula');
            $table->unique('orden');
        });

        // Conserva el orden relativo que tenían las operadoras por grupo y lo
        // convierte en una rotación global 1..N.
        $operadoras = DB::table('usuarios')
            ->whereNotNull('grupo_atencion')
            ->orderBy('grupo_atencion')
            ->orderBy('orden_grupo')
            ->orderBy('id')
            ->pluck('id');

        foreach ($operadoras as $indice => $id) {
            DB::table('usuarios')->where('id', $id)->update(['orden' => $indice + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['orden']);
            $table->dropIndex(['cedula']);
            $table->dropColumn(['cedula', 'orden']);
        });
    }
};
