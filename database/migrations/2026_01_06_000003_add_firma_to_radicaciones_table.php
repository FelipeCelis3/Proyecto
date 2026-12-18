<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->foreignId('firma_id')->nullable()->after('asesor_id')
                ->constrained('firmas')->nullOnDelete();

            // El grupo queda como dato histórico de las radicaciones anteriores.
            $table->string('grupo', 50)->nullable()->change();

            $table->index(['firma_id', 'created_at']);
            $table->index(['usuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex(['firma_id', 'created_at']);
            $table->dropIndex(['usuario_id', 'created_at']);
            $table->dropConstrainedForeignId('firma_id');
        });
    }
};
