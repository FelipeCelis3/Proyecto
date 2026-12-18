<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->decimal('total_pagado', 14, 2)->default(0)->after('valor_total');
            $table->decimal('saldo', 14, 2)->nullable()
                ->storedAs('CASE WHEN valor_total IS NULL THEN NULL ELSE valor_total - total_pagado END')
                ->after('total_pagado');
            $table->index('saldo');
            $table->index('tipo_proceso');
        });

        DB::statement('
            UPDATE radicaciones r
            SET total_pagado = (
                SELECT COALESCE(SUM(p.monto), 0) FROM pagos p WHERE p.radicacion_id = r.id
            )
        ');
    }

    public function down(): void
    {
        Schema::table('radicaciones', function (Blueprint $table) {
            $table->dropIndex(['saldo']);
            $table->dropIndex(['tipo_proceso']);
            $table->dropColumn(['saldo', 'total_pagado']);
        });
    }
};
