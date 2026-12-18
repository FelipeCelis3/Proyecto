<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registro_actividad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_que_actua_id')->constrained('usuarios')->restrictOnDelete();
            $table->string('accion', 100);
            $table->foreignId('usuario_afectado_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->json('detalle')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('usuario_que_actua_id');
            $table->index('usuario_afectado_id');
            $table->index('created_at');
            $table->index('accion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_actividad');
    }
};
