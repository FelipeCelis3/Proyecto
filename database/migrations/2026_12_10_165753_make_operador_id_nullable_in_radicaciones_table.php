<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropForeign(['operador_id']);
        });

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('operador_id')->nullable()->change();
        });

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->foreign('operador_id')->references('id')->on('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropForeign(['operador_id']);
        });

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('operador_id')->nullable(false)->change();
        });

        Schema::table('radicaciones', function (Blueprint $table) {
            $table->foreign('operador_id')->references('id')->on('usuarios')->restrictOnDelete();
        });
    }
};
