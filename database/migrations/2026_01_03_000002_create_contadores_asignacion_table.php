<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contadores_asignacion', function (Blueprint $table) {
            $table->id();
            $table->string('grupo', 50)->unique();
            $table->unsignedBigInteger('ultimo_operador_id')->nullable();
            $table->unsignedSmallInteger('ultimo_orden_asignado')->nullable();
            $table->timestamps();

            $table->foreign('ultimo_operador_id')->references('id')->on('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contadores_asignacion');
    }
};
