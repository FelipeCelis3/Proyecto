<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->softDeletes();
            $table->foreignId('eliminada_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->text('motivo_eliminacion')->nullable();
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('eliminada_por_id');
            $table->dropIndex(['deleted_at']);
            $table->dropColumn('motivo_eliminacion');
            $table->dropSoftDeletes();
        });
    }
};
