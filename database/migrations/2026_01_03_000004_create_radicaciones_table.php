<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radicaciones', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('operador_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('asesor_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('grupo', 50);
            $table->string('estado', 30)->default('en_proceso');
            $table->string('tipo_proceso', 60)->nullable();
            $table->decimal('valor_total', 14, 2)->nullable();
            $table->json('datos_formulario');
            $table->string('identificador_envio', 100)->unique();
            $table->unsignedTinyInteger('activa_unica')->nullable()->virtualAs("CASE WHEN estado = 'en_proceso' THEN 1 ELSE NULL END");
            $table->timestamps();

            $table->index('usuario_id');
            $table->index('operador_id');
            $table->index('asesor_id');
            $table->index('estado');
            $table->index('grupo');
            $table->unique(['usuario_id', 'activa_unica'], 'radicaciones_usuario_activa_unica');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radicaciones');
    }
};
