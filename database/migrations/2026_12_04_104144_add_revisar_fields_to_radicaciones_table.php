<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('revisar_indicador', 60)->nullable()->after('datos_formulario');
            $table->text('revisar_motivo')->nullable()->after('revisar_indicador');
            $table->timestamp('revisada_en')->nullable()->after('revisar_motivo');
            $table->foreignId('revisada_por_id')->nullable()->after('revisada_en')->constrained('usuarios');
            $table->text('revisada_nota')->nullable()->after('revisada_por_id');

            $table->index('revisar_indicador', 'radicaciones_revisar_indicador_index');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex('radicaciones_revisar_indicador_index');
            $table->dropConstrainedForeignId('revisada_por_id');
            $table->dropColumn([
                'revisar_indicador',
                'revisar_motivo',
                'revisada_en',
                'revisada_nota',
            ]);
        });
    }
};
