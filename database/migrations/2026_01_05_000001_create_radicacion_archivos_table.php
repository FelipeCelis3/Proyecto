<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radicacion_archivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radicacion_id')->constrained('radicaciones')->cascadeOnDelete();
            $table->string('nombre_original', 255);
            $table->string('nombre_almacenado', 100);
            $table->string('ruta', 500);
            $table->unsignedBigInteger('tamano');
            $table->string('mime', 150);
            $table->char('hash_sha256', 64);
            $table->timestamps();

            $table->index(['radicacion_id', 'created_at']);
            $table->index('hash_sha256');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radicacion_archivos');
    }
};
