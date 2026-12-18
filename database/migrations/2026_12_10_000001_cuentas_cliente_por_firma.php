<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->unsignedBigInteger('firma_id')->nullable()->after('rol_id');
            $tabla->string('correo_acceso', 255)->nullable()->after('correo');
            $tabla->unique('firma_id', 'usuarios_firma_id_unique');
            $tabla->unique('correo_acceso', 'usuarios_correo_acceso_unique');
            $tabla->foreign('firma_id')->references('id')->on('firmas')->nullOnDelete();
        });

        $clientes = DB::table('usuarios')
            ->join('roles', 'roles.id', '=', 'usuarios.rol_id')
            ->where('roles.slug', 'usuario')
            ->pluck('usuarios.id');

        $firmasUsadas = [];
        $correosUsados = [];

        foreach ($clientes as $usuarioId) {
            $firmaId = DB::table('firmas')->where('user_id', $usuarioId)->value('id');

            if ($firmaId === null) {
                $firmaId = DB::table('radicaciones')
                    ->where('usuario_id', $usuarioId)
                    ->whereNotNull('firma_id')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->value('firma_id');
            }

            if ($firmaId === null || isset($firmasUsadas[$firmaId])) {
                continue;
            }

            $correo = mb_strtolower(trim((string) DB::table('usuarios')->where('id', $usuarioId)->value('correo')));
            if ($correo === '' || isset($correosUsados[$correo])) {
                $correo = null;
            } else {
                $correosUsados[$correo] = true;
            }

            $firmasUsadas[$firmaId] = true;

            DB::table('usuarios')->where('id', $usuarioId)->update([
                'firma_id' => $firmaId,
                'correo_acceso' => $correo,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->dropForeign(['firma_id']);
            $tabla->dropUnique('usuarios_firma_id_unique');
            $tabla->dropUnique('usuarios_correo_acceso_unique');
            $tabla->dropColumn(['firma_id', 'correo_acceso']);
        });
    }
};
