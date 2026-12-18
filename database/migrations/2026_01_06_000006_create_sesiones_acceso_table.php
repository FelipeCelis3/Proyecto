<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_acceso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('session_id', 100)->nullable();
            $table->timestamp('inicio_at');
            $table->timestamp('ultima_actividad_at');
            $table->timestamp('fin_at')->nullable();
            $table->string('motivo_cierre', 20)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['usuario_id', 'inicio_at']);
            $table->index(['fin_at', 'ultima_actividad_at']);
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_acceso');
    }
};
