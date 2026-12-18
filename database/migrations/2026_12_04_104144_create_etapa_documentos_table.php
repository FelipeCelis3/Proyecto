<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapa_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radicacion_etapa_id')->constrained('radicacion_etapas')->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('ruta', 512);
            $table->string('nombre_original', 255);
            $table->unsignedBigInteger('tamano');
            $table->string('mime', 100)->nullable();
            $table->string('sha256', 64);
            $table->foreignId('subido_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();

            $table->unique(['radicacion_etapa_id', 'version'], 'etapa_documentos_version_unique');
            $table->index('created_at', 'etapa_documentos_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapa_documentos');
    }
};
