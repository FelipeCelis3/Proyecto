<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('firmas', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->unique()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('verificada_en')->nullable()->after('activa');
        });

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('titular_correo', 255)->nullable()->after('titular_cedula');
        });

        // Backfill titular_correo from usuarios.correo
        DB::statement('UPDATE radicaciones r INNER JOIN usuarios u ON u.id = r.usuario_id SET r.titular_correo = u.correo WHERE r.titular_correo IS NULL');

        // Revisar: remove old indicators, add misma_cedula_otra_firma
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropColumn(['revisar_indicador', 'revisar_motivo']);
        });
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('revisar_misma_cedula_otra_firma', 255)->nullable()->after('identificador_envio');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropColumn('revisar_misma_cedula_otra_firma');
        });
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('revisar_indicador', 80)->nullable()->after('identificador_envio');
            $table->text('revisar_motivo')->nullable()->after('revisar_indicador');
        });

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropColumn('titular_correo');
        });

        Schema::table('firmas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('verificada_en');
        });
    }
};
