<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('firmas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nombre_normalizado', 150)->unique();
            $table->foreignId('operador_id')->constrained('usuarios')->restrictOnDelete();
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->index(['activa', 'nombre']);
            $table->index('operador_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firmas');
    }
};
