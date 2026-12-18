<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            if (! Schema::hasColumn('radicaciones', 'titular_celular')) {
                $table->string('titular_celular', 30)->nullable()->after('titular_correo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            if (Schema::hasColumn('radicaciones', 'titular_celular')) {
                $table->dropColumn('titular_celular');
            }
        });
    }
};
