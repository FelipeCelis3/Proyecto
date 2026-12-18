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
            $table->string('titular_nombre', 255)->nullable()->after('usuario_id');
            $table->string('titular_cedula', 30)->nullable()->after('titular_nombre');

            $table->index('titular_nombre', 'radicaciones_titular_nombre_index');
            $table->index('titular_cedula', 'radicaciones_titular_cedula_index');
        });

        DB::table('radicaciones as r')
            ->join('usuarios as u', 'u.id', '=', 'r.usuario_id')
            ->update([
                'r.titular_nombre' => DB::raw('u.nombre'),
                'r.titular_cedula' => DB::raw('u.cedula'),
            ]);
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex('radicaciones_titular_nombre_index');
            $table->dropIndex('radicaciones_titular_cedula_index');
            $table->dropColumn(['titular_nombre', 'titular_cedula']);
        });
    }
};
