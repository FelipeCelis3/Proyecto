<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // operador_id NULL = firma rotativa; con valor = firma fija.
        Schema::table('firmas', function (Blueprint $table) {
            $table->unsignedBigInteger('operador_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('firmas', function (Blueprint $table) {
            $table->unsignedBigInteger('operador_id')->nullable(false)->change();
        });
    }
};
