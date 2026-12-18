<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->text('clave_documentos_cifrada')->nullable()->after('clave_documentos_hash');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropColumn('clave_documentos_cifrada');
        });
    }
};
