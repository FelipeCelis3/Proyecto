<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El correo deja de ser la identidad del cliente: varias firmas pueden
        // compartir el mismo correo de acceso. La unicidad del personal se
        // valida en la aplicación.
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique('usuarios_correo_unique');
        });

        Schema::create('firma_password_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firma_id')->constrained('firmas')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->string('correo', 255);
            $table->string('token_hash', 64)->index();
            $table->timestamp('expira_en');
            $table->timestamp('usado_en')->nullable();
            $table->timestamps();

            $table->index(['firma_id', 'tipo', 'usado_en']);
        });

        // Las firmas existentes ya eran operativas: no deben quedar pendientes
        // al activar la verificación opcional.
        DB::table('firmas')->whereNull('verificada_en')->update(['verificada_en' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('firma_password_tokens');

        Schema::table('usuarios', function (Blueprint $table) {
            $table->unique('correo');
        });
    }
};
