<?php

namespace Database\Seeders;

use App\Models\EtapaDocumento;
use App\Models\Firma;
use App\Models\Pago;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use App\Services\PermisosService;
use App\Services\RadicacionProcesoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * TEMPORAL: crea operadoras, varias firmas por operadora y radicaciones de
 * ejemplo con 0 %, 40 % y 100 % de pago en distintas etapas del proceso.
 * IMPORTANTE: elimine estos datos antes de pasar a producción.
 */
class RadicacionesPruebaSeeder extends Seeder
{
    public function run(): void
    {
        $rolUsuario = Role::query()->where('slug', 'usuario')->first();
        $rolOperador = Role::query()->where('slug', 'operador')->first();

        if (! $rolUsuario || ! $rolOperador) {
            return;
        }

        if (User::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->whereNotNull('orden')
            ->count() < 3) {
            $this->call(OperadorasPruebaSeeder::class);
        }

        $operadoras = User::query()
            ->where('activo', true)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->whereNotNull('orden')
            ->orderBy('orden')
            ->get();

        if ($operadoras->isEmpty()) {
            return;
        }

        // Varias firmas por operadora: dos por cada una.
        $firmas = collect();
        foreach ($operadoras as $operadora) {
            foreach ([1, 2] as $indiceFirma) {
                $firmas->push(Firma::query()->updateOrCreate(
                    ['nombre_normalizado' => 'firma '.$operadora->id.' '.$indiceFirma],
                    [
                        'nombre' => 'Firma '.$operadora->id.'-'.$indiceFirma,
                        'operador_id' => $operadora->id,
                        'activa' => true,
                    ]
                ));
            }
        }

        $permisosService = app(PermisosService::class);
        $procesoService = app(RadicacionProcesoService::class);

        $ejemplos = [
            [
                'sufijo' => 'cero',
                'porcentaje' => 0,
                'etapas_completas' => 1,
                'cedula' => '3000000001',
            ],
            [
                'sufijo' => 'cuarenta',
                'porcentaje' => 40,
                'etapas_completas' => 3,
                'cedula' => '3000000002',
            ],
            [
                'sufijo' => 'cien',
                'porcentaje' => 100,
                'etapas_completas' => 5,
                'cedula' => '3000000003',
            ],
        ];

        foreach ($ejemplos as $indice => $ejemplo) {
            $correo = "titular.{$ejemplo['sufijo']}@centro.prueba";
            $usuario = User::query()->updateOrCreate(
                ['correo' => $correo],
                [
                    'nombre' => 'Titular '.ucfirst($ejemplo['sufijo']),
                    'cedula' => $ejemplo['cedula'],
                    'password' => Hash::make('Temporal123'),
                    'rol_id' => $rolUsuario->id,
                    'activo' => true,
                    'debe_cambiar_password' => true,
                ]
            );
            $usuario->load('rol');
            $permisosService->copiarPermisosDeRol($usuario);

            /** @var Firma $firma */
            $firma = $firmas[$indice % $firmas->count()];
            $operadora = $firma->operador;

            $numero = 'RAD-'.date('Y').'-8'.str_pad((string) ($indice + 1), 5, '0', STR_PAD_LEFT);
            $radicacion = Radicacion::query()->updateOrCreate(
                ['numero' => $numero],
                [
                    'usuario_id' => $usuario->id,
                    'operador_id' => $operadora->id,
                    'firma_id' => $firma->id,
                    'estado' => Radicacion::ESTADO_EN_PROCESO,
                    'tipo_proceso' => Radicacion::TIPO_PERSONA_NATURAL_NO_COMERCIANTE,
                    'tipo_tramite' => 'conciliacion_extrajudicial',
                    'area_tramite' => 'judicial',
                    'titular_nombre' => $usuario->nombre,
                    'titular_cedula' => $usuario->cedula,
                    'valor_total' => 1000000,
                    'datos_formulario' => [
                        'nombre' => $usuario->nombre,
                        'correo' => $usuario->correo,
                        'cedula' => $usuario->cedula,
                        'firma' => $firma->nombre,
                    ],
                    'identificador_envio' => 'seed-'.$ejemplo['sufijo'],
                ]
            );

            $procesoService->inicializar($radicacion);
            $radicacion->unsetRelation('etapas');

            // Completa las etapas indicadas con su PDF de ejemplo para que la
            // lista muestre estados distintos (en la app solo se completa al
            // subir el PDF de cada etapa).
            $radicacion->load('etapas');
            foreach ($radicacion->etapas as $etapa) {
                if ((int) $etapa->numero > (int) $ejemplo['etapas_completas']) {
                    continue;
                }

                if ((int) $etapa->numero === 1) {
                    continue;
                }

                $etapa->completada_en = now();
                $etapa->save();

                $contenido = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
                $ruta = 'radicaciones_etapas/'.$radicacion->id.'/etapa-'.$etapa->numero.'/'.Str::random(40).'-v1.pdf';
                Storage::disk('local')->put($ruta, $contenido);

                EtapaDocumento::query()->updateOrCreate(
                    ['radicacion_etapa_id' => $etapa->id, 'version' => 1],
                    [
                        'ruta' => $ruta,
                        'nombre_original' => 'Etapa '.$etapa->numero.'.pdf',
                        'tamano' => strlen($contenido),
                        'mime' => 'application/pdf',
                        'sha256' => hash('sha256', $contenido),
                        'subido_por_id' => $operadora->id,
                    ]
                );
            }

            $radicacion->unsetRelation('etapas');
            $procesoService->sincronizarEstado($radicacion);

            $monto = round(1000000 * $ejemplo['porcentaje'] / 100, 2);
            if ($monto > 0) {
                Pago::query()->updateOrCreate(
                    ['token_envio' => 'seed-pago-'.$ejemplo['sufijo']],
                    [
                        'radicacion_id' => $radicacion->id,
                        'monto' => $monto,
                        'tipo' => Pago::TIPO_PAGO,
                        'fecha' => now()->toDateString(),
                        'nota' => 'Pago de ejemplo.',
                        'registrado_por' => $operadora->id,
                    ]
                );
            }

            $radicacion->refresh();
        }
    }
}
