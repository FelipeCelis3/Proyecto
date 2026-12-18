<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modulo_id')->constrained('modulos')->cascadeOnDelete();
            $table->string('accion', 20);
            $table->timestamps();

            $table->unique(['modulo_id', 'accion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};
