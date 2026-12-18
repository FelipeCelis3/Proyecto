<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicacion_cambios', function (Blueprint $table) {
            $table->text('motivo')->nullable()->after('valor_nuevo');
        });
    }

    public function down(): void
    {
        Schema::table('radicacion_cambios', function (Blueprint $table) {
            $table->dropColumn('motivo');
        });
    }
};
