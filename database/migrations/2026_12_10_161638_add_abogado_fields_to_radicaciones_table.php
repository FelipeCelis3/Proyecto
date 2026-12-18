<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            if (! Schema::hasColumn('radicaciones', 'abogado_nombre')) {
                $table->string('abogado_nombre', 180)->nullable()->after('firma_id');
            }
            if (! Schema::hasColumn('radicaciones', 'abogado_cedula')) {
                $table->string('abogado_cedula', 20)->nullable()->after('abogado_nombre');
            }
            if (! Schema::hasColumn('radicaciones', 'abogado_tarjeta_profesional')) {
                $table->string('abogado_tarjeta_profesional', 80)->nullable()->after('abogado_cedula');
            }
        });
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            if (Schema::hasColumn('radicaciones', 'abogado_tarjeta_profesional')) {
                $table->dropColumn('abogado_tarjeta_profesional');
            }
            if (Schema::hasColumn('radicaciones', 'abogado_cedula')) {
                $table->dropColumn('abogado_cedula');
            }
            if (Schema::hasColumn('radicaciones', 'abogado_nombre')) {
                $table->dropColumn('abogado_nombre');
            }
        });
    }
};
