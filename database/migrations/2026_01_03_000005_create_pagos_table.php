<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radicacion_id')->constrained('radicaciones')->restrictOnDelete();
            $table->decimal('monto', 14, 2);
            $table->string('tipo', 20); // pago | ajuste
            $table->date('fecha');
            $table->text('nota')->nullable();
            $table->foreignId('registrado_por')->constrained('usuarios')->restrictOnDelete();
            $table->timestamps();

            $table->index('radicacion_id');
            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
