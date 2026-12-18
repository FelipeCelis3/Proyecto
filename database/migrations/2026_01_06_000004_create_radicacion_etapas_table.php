<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radicacion_etapas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radicacion_id')->constrained('radicaciones')->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');
            $table->string('clave', 40);
            $table->string('nombre');
            $table->timestamp('completada_en')->nullable();
            $table->timestamps();

            $table->unique(['radicacion_id', 'numero']);
            $table->index(['radicacion_id', 'completada_en']);
            $table->index(['completada_en', 'numero']);
        });

        $etapas = (array) config('proceso.etapas', []);
        if ($etapas === []) {
            return;
        }

        DB::table('radicaciones')
            ->orderBy('id')
            ->chunkById(200, function ($radicaciones) use ($etapas) {
                $filas = [];
                $ahora = now();

                foreach ($radicaciones as $radicacion) {
                    $finalizada = (string) $radicacion->estado === 'finalizado';

                    foreach ($etapas as $indice => $etapa) {
                        $numero = (int) ($etapa['numero'] ?? ($indice + 1));
                        $completada = $numero === 1 ? ($radicacion->created_at ?: $ahora) : null;

                        // Las radicaciones que ya estaban finalizadas conservan
                        // todas sus etapas completas.
                        if ($finalizada) {
                            $completada = $radicacion->updated_at ?: ($radicacion->created_at ?: $ahora);
                        }

                        $filas[] = [
                            'radicacion_id' => $radicacion->id,
                            'numero' => $numero,
                            'clave' => (string) ($etapa['clave'] ?? 'etapa_'.$numero),
                            'nombre' => (string) ($etapa['nombre'] ?? 'Etapa '.$numero),
                            'completada_en' => $completada,
                            'created_at' => $ahora,
                            'updated_at' => $ahora,
                        ];
                    }
                }

                if ($filas !== []) {
                    DB::table('radicacion_etapas')->insert($filas);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('radicacion_etapas');
    }
};
