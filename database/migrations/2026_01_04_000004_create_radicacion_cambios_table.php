<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radicacion_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radicacion_id')->constrained('radicaciones')->restrictOnDelete();
            $table->string('campo', 40);
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['radicacion_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radicacion_cambios');
    }
};
