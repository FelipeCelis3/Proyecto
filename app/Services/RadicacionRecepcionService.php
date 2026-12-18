<?php

namespace App\Services;

use App\Exceptions\RadicacionRecepcionException;
use App\Models\Radicacion;
use App\Notifications\RadicacionConfirmacionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class RadicacionRecepcionService
{
    public function __construct(
        protected FirmaService $firmaService,
        protected RadicacionNumeroService $radicacionNumeroService,
        protected RadicacionArchivoService $archivoService,
        protected RadicacionProcesoService $procesoService,
    ) {
    }

    /**
     * Flujo para formulario público (sin identificador_envio externo obligatorio).
     * @param array<string,mixed> $payload
     * @return array{radicacion:Radicacion,creada:bool,firma_texto_guardado:string}
     */
    public function procesarRadicacion(array $payload): array
    {
        $payload['identificador_envio'] = (string) \Illuminate\Support\Str::uuid();

        return $this->recibir($payload);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{radicacion:Radicacion,creada:bool}
     */
    public function recibir(array $payload): array
    {
        $identificadorEnvio = trim((string) ($payload['identificador_envio'] ?? ''));
        if ($identificadorEnvio === '') {
            throw RadicacionRecepcionException::conEstado('El identificador de envío es obligatorio.', 422);
        }

        $existente = Radicacion::query()->where('identificador_envio', $identificadorEnvio)->first();
        if ($existente) {
            return ['radicacion' => $existente, 'creada' => false];
        }

        $camposSistema = (array) config('radicacion.campos_sistema', []);
        $campoCorreo = (string) ($camposSistema['correo'] ?? 'correo');
        $campoNombre = (string) ($camposSistema['nombre'] ?? 'nombre');
        $campoCedula = (string) ($camposSistema['cedula'] ?? 'cedula');
        $campoFirma = (string) ($camposSistema['firma'] ?? 'firma');
        $campoTipo = (string) ($camposSistema['tipo_proceso'] ?? 'tipo_proceso');
        $campoArea = (string) ($camposSistema['area'] ?? 'area');

        $correo = mb_strtolower(trim((string) ($payload[$campoCorreo] ?? '')));
        $nombre = trim((string) ($payload[$campoNombre] ?? ($payload['nombre_titular'] ?? '')));
        $cedula = preg_replace('/\D+/', '', (string) ($payload[$campoCedula] ?? '')) ?? '';
        $firmaNombre = trim((string) preg_replace('/\s+/u', ' ', (string) ($payload[$campoFirma] ?? '')));
        $tipoProceso = $payload[$campoTipo] ?? ($payload['tipo_proceso'] ?? null);
        $tipoProceso = is_string($tipoProceso) && trim($tipoProceso) !== '' ? trim($tipoProceso) : null;
        $area = $payload[$campoArea] ?? ($payload['area'] ?? null);
        $area = is_string($area) && trim($area) !== '' ? trim($area) : null;

        $errores = [];
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = ['El correo no es válido.'];
        }
        if ($nombre === '') {
            $errores['nombre'] = ['El nombre del titular es obligatorio.'];
        }
        if ($cedula === '' || strlen($cedula) < 5 || strlen($cedula) > 20) {
            $errores['cedula'] = ['La cédula del titular no es válida.'];
        }
        if ($firmaNombre === '') {
            $errores['firma'] = ['La firma es obligatoria.'];
        } else {
            $normalizada = \App\Services\FirmaService::normalizarStatic($firmaNombre);
            if (mb_strlen($normalizada) < 3) {
                $errores['firma'] = ['La firma debe tener al menos 3 caracteres.'];
            } elseif (mb_strlen($normalizada) > 80) {
                $errores['firma'] = ['La firma es demasiado larga.'];
            } elseif (preg_match('/[\x00-\x1F\x7F]/u', $firmaNombre)) {
                $errores['firma'] = ['La firma contiene caracteres no permitidos.'];
            }
        }

        $tiposPermitidos = array_keys((array) config('radicacion.tipos_proceso', []));
        if ($tipoProceso !== null && ! in_array($tipoProceso, $tiposPermitidos, true)) {
            $errores['tipo_proceso'] = ['El tipo de proceso no es válido.'];
        }

        $areasPermitidas = array_keys((array) config('radicacion.areas', []));
        if ($tipoProceso === Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL) {
            if ($area === null) {
                $errores['area'] = ['El área es obligatoria para conciliación extrajudicial.'];
            } elseif (! in_array($area, $areasPermitidas, true)) {
                $errores['area'] = ['El área no es válida.'];
            }
        } else {
            $area = null;
        }

        if (! empty($errores)) {
            throw RadicacionRecepcionException::conEstado('Los datos enviados no son válidos.', 422, $errores);
        }

        $datosFormulario = $payload;
        unset($datosFormulario['identificador_envio']);

        $archivos = $payload['archivos'] ?? [];
        if (! is_array($archivos)) {
            throw RadicacionRecepcionException::conEstado(
                'Los archivos adjuntos no son válidos.',
                422,
                ['archivos' => ['Los archivos adjuntos no son válidos.']]
            );
        }

        try {
            $resultado = DB::transaction(function () use (
                $identificadorEnvio, $correo, $nombre, $cedula, $firmaNombre, $tipoProceso,
                $area, $datosFormulario, $archivos
            ) {
                $duplicada = Radicacion::query()->where('identificador_envio', $identificadorEnvio)->lockForUpdate()->first();
                if ($duplicada) {
                    return ['radicacion' => $duplicada, 'firma_texto_guardado' => $duplicada->firma?->nombre ?? $firmaNombre];
                }

                $resultadoFirma = $this->firmaService->resolverOCrear($firmaNombre);
                $firma = $resultadoFirma['firma'];
                $operador = $resultadoFirma['operador'];

                if ($firma->activa === false) {
                    throw RadicacionRecepcionException::conEstado('La firma está inactiva.', 503);
                }

                $revisar = null;
                if ($cedula !== '') {
                    $otraFirma = Radicacion::query()
                        ->where('titular_cedula', $cedula)
                        ->where('firma_id', '!=', $firma->id)
                        ->exists();
                    if ($otraFirma) {
                        $revisar = 'La cédula ya aparece en radicaciones de otra firma.';
                    }
                }

                $numero = $this->radicacionNumeroService->generar();

                $radicacion = new Radicacion();
                $radicacion->numero = $numero;
                $radicacion->usuario_id = null;
                $radicacion->operador_id = $operador->id;
                $radicacion->firma_id = $firma->id;
                $radicacion->estado = Radicacion::ESTADO_EN_PROCESO;
                $radicacion->tipo_proceso = $tipoProceso;
                $radicacion->area = $area;
                $radicacion->titular_nombre = $nombre;
                $radicacion->titular_cedula = $cedula;
                $radicacion->titular_correo = $correo;
                $radicacion->revisar_misma_cedula_otra_firma = $revisar;
                $radicacion->datos_formulario = $datosFormulario;
                $radicacion->identificador_envio = $identificadorEnvio;
                $radicacion->save();

                $this->procesoService->inicializar($radicacion);
                $this->archivoService->guardarDesdeEntrada($radicacion, $archivos);

                $radicacionId = $radicacion->id;
                $numeroGuardado = $radicacion->numero;
                $firmaNombreGuardada = $firma->nombre;
                $operadorNombre = $operador->name ?? '—';
                $nombreMail = $nombre;
                $cedulaMail = $cedula;
                $correoMail = $correo;
                $firmaTalCualMail = $firmaNombre;
                $datosFormularioMail = $datosFormulario;

                if ((bool) config('radicacion.enviar_confirmacion_a_la_persona', true)) {
                    $correoAviso = $correo;
                    $numeroAviso = $numero;
                    DB::afterCommit(function () use ($correoAviso, $numeroAviso) {
                        try {
                            Notification::route('mail', $correoAviso)->notify(
                                new RadicacionConfirmacionNotification($numeroAviso)
                            );
                        } catch (\Throwable $e) {
                            Log::warning('radicacion.confirmacion_no_enviada', [
                                'radicacion' => $numeroAviso,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    });
                }

                DB::afterCommit(function () use ($radicacionId, $nombreMail, $cedulaMail, $correoMail, $firmaTalCualMail, $datosFormularioMail, $operadorNombre) {
                    try {
                        $rad = Radicacion::query()->with(['firma', 'operador', 'archivos'])->find($radicacionId);
                        if ($rad) {
                            $this->enviarCorreoCentro($rad, $nombreMail, $cedulaMail, $correoMail, $firmaTalCualMail, $datosFormularioMail, $operadorNombre);
                        }
                    } catch (\Throwable $e) {
                        Log::error('radicacion.correo_centro_fallo_after_commit', [
                            'radicacion_id' => $radicacionId,
                            'error' => $e->getMessage(),
                        ]);
                        try {
                            $rad2 = Radicacion::query()->find($radicacionId);
                            if ($rad2) {
                                $df = is_array($rad2->datos_formulario) ? $rad2->datos_formulario : [];
                                $df['correo_centro_error'] = 'No se pudo enviar el correo al centro: '.$e->getMessage();
                                $df['correo_centro_error_en'] = now()->toIso8601String();
                                $rad2->datos_formulario = $df;
                                $rad2->save();
                            }
                        } catch (\Throwable) {
                            // ignore
                        }
                    }
                });

                return ['radicacion' => $radicacion, 'firma_texto_guardado' => $firmaNombreGuardada];
            }, 3);
        } catch (RadicacionRecepcionException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            $existente = Radicacion::query()->where('identificador_envio', $identificadorEnvio)->first();
            if ($existente) {
                return ['radicacion' => $existente, 'creada' => false, 'firma_texto_guardado' => $existente->firma?->nombre ?? $firmaNombre];
            }
            throw $e;
        } catch (\RuntimeException $e) {
            if (in_array($e->getMessage(), [
                'SIN_OPERADORAS_ACTIVAS',
                'FIRMA_SIN_OPERADORA_ACTIVA',
                'FIRMA_INACTIVA',
                'FIRMA_NO_DISPONIBLE',
            ], true)) {
                throw RadicacionRecepcionException::conEstado(
                    'En este momento la firma no tiene una operadora disponible. Intente más tarde.',
                    503
                );
            }
            throw $e;
        }

        return [
            'radicacion' => $resultado['radicacion'],
            'creada' => (bool) $resultado['radicacion']->wasRecentlyCreated,
            'firma_texto_guardado' => $resultado['firma_texto_guardado'],
        ];
    }

    /**
     * @param array<string,mixed> $datosFormulario
     */
    private function enviarCorreoCentro(Radicacion $radicacion, string $nombre, string $cedula, string $correo, string $firmaTalCual, array $datosFormulario, ?string $operadoraNombre = null): void
    {
        $destino = trim((string) config('formulario_radicacion.centro_correo_destino', ''));
        if ($destino === '') {
            $destino = trim((string) config('radicacion.centro_correo_destino', ''));
        }
        if ($destino === '') {
            return;
        }

        $tipos = (array) config('radicacion.tipos_proceso', []);
        $areas = (array) config('radicacion.areas', []);
        $tipoTexto = (string) ($tipos[$radicacion->tipo_proceso] ?? $radicacion->tipo_proceso ?? '—');
        $areaTexto = $radicacion->etiquetaArea() ?? '—';

        $archivosLista = [];
        foreach ($radicacion->archivos as $a) {
            $archivosLista[] = [
                'nombre_original' => $a->nombre_original,
                'tamano_legible' => $a->tamanoLegible(),
                'tipo' => $a->mime ?? 'application/octet-stream',
                'sha256' => $a->hash_sha256,
            ];
        }

        $fechaHora = now()->timezone('America/Bogota')->format('Y-m-d H:i:s');
        $ip = (string) ($datosFormulario['ip'] ?? request()->ip() ?? '—');
        $opNombre = $operadoraNombre ?: ($radicacion->operador?->name ?? '—');

        try {
            \Illuminate\Support\Facades\Mail::to($destino)->send(new \App\Mail\NuevaRadicacionCentroMail(
                $radicacion,
                $nombre,
                $cedula,
                $correo,
                $tipoTexto,
                $areaTexto,
                $firmaTalCual,
                $opNombre,
                $fechaHora,
                $ip,
                $archivosLista,
            ));
        } catch (\Throwable $e) {
            Log::error('radicacion.correo_centro_fallo', [
                'radicacion_id' => $radicacion->id,
                'numero' => $radicacion->numero,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
