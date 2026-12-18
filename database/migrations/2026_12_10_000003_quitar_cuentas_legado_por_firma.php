<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('firma_password_tokens');

        Schema::table('firmas', function (Blueprint $tabla) {
            $tabla->dropConstrainedForeignId('user_id');
            $tabla->dropColumn('verificada_en');
        });
    }

    public function down(): void
    {
        Schema::table('firmas', function (Blueprint $tabla) {
            $tabla->foreignId('user_id')->nullable()->after('id')->unique()->constrained('usuarios')->nullOnDelete();
            $tabla->timestamp('verificada_en')->nullable()->after('activa');
        });

        Schema::create('firma_password_tokens', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('firma_id')->constrained('firmas')->cascadeOnDelete();
            $tabla->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $tabla->string('tipo', 20);
            $tabla->string('correo', 255);
            $tabla->string('token_hash', 64)->index();
            $tabla->timestamp('expira_en');
            $tabla->timestamp('usado_en')->nullable();
            $tabla->timestamps();

            $tabla->index(['firma_id', 'tipo', 'usado_en']);
        });
    }
};
