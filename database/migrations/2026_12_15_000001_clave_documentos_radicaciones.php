<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->string('clave_documentos_hash')->nullable()->after('motivo_eliminacion');
            $table->timestamp('clave_documentos_generada_en')->nullable()->after('clave_documentos_hash');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropColumn(['clave_documentos_hash', 'clave_documentos_generada_en']);
        });
    }
};
