<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->foreignId('eliminado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->text('motivo_eliminacion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('eliminado_por_id');
            $table->dropColumn('motivo_eliminacion');
        });
    }
};
