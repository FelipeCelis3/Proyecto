<?php

namespace App\Services;

use App\Exceptions\RadicacionRecepcionException;
use App\Models\Radicacion;
use App\Models\User;
use App\Notifications\RadicacionConfirmacionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class RadicacionClienteService
{
    public function __construct(
        protected RadicacionNumeroService $radicacionNumeroService,
        protected RadicacionArchivoService $archivoService,
        protected RadicacionProcesoService $procesoService,
    ) {
    }

    /**
     * Crea una radicación para el cliente autenticado (sin asignación automática).
     *
     * @param array<string,mixed> $payload
     * @return array{radicacion:Radicacion,creada:bool,firma_texto_guardado:string}
     */
    public function crearDesdeCliente(User $cliente, array $payload): array
    {
        if (! $cliente->firma_id || ! $cliente->firma) {
            throw RadicacionRecepcionException::conEstado('Tu cuenta no tiene una firma asociada. Contacta al centro.', 422);
        }

        $firma = $cliente->firma;
        if (! $firma->activa) {
            throw RadicacionRecepcionException::conEstado('La firma de tu cuenta está inactiva. Contacta al centro.', 503);
        }

        $identificadorEnvio = trim((string) ($payload['identificador_envio'] ?? ''));
        if ($identificadorEnvio === '') {
            $identificadorEnvio = (string) Str::uuid();
        }

        $existente = Radicacion::query()->where('identificador_envio', $identificadorEnvio)->first();
        if ($existente) {
            return ['radicacion' => $existente, 'creada' => false, 'firma_texto_guardado' => $firma->nombre];
        }

        $correo = mb_strtolower(trim((string) ($payload['correo'] ?? '')));
        $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) ($payload['nombre'] ?? '')));
        $cedula = preg_replace('/\D+/', '', (string) ($payload['cedula'] ?? '')) ?? '';
        $celular = trim((string) ($payload['celular'] ?? ''));

        $abogadoNombre = trim((string) preg_replace('/\s+/u', ' ', (string) ($payload['abogado_nombre'] ?? '')));
        $abogadoCedula = preg_replace('/\D+/', '', (string) ($payload['abogado_cedula'] ?? '')) ?? '';
        $abogadoTarjeta = trim((string) ($payload['abogado_tarjeta_profesional'] ?? ''));

        $tipoProceso = $payload['tipo_proceso'] ?? null;
        $tipoProceso = is_string($tipoProceso) && trim($tipoProceso) !== '' ? trim($tipoProceso) : null;
        $area = $payload['area'] ?? null;
        $area = is_string($area) && trim($area) !== '' ? trim($area) : null;

        $errores = [];
        if ($abogadoNombre === '' || mb_strlen($abogadoNombre) < 3) {
            $errores['abogado_nombre'] = ['El nombre del abogado es obligatorio.'];
        }
        if ($abogadoCedula === '' || strlen($abogadoCedula) < 6 || strlen($abogadoCedula) > 12) {
            $errores['abogado_cedula'] = ['La cédula del abogado debe tener entre 6 y 12 dígitos.'];
        }
        if ($abogadoTarjeta === '') {
            $errores['abogado_tarjeta_profesional'] = ['El número de tarjeta profesional es obligatorio.'];
        }
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = ['El correo no es válido.'];
        }
        if ($nombre === '') {
            $errores['nombre'] = ['El nombre del cliente es obligatorio.'];
        }
        if ($cedula === '' || strlen($cedula) < 6 || strlen($cedula) > 12) {
            $errores['cedula'] = ['La cédula del cliente no es válida.'];
        }
        if ($celular === '' || ! preg_match('/^[0-9 .\-]{7,30}$/', $celular)) {
            $errores['celular'] = ['Escribe un número de celular válido.'];
        }

        $tiposPermitidos = array_keys((array) config('radicacion.tipos_proceso', []));
        if ($tipoProceso === null || ! in_array($tipoProceso, $tiposPermitidos, true)) {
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

        $datosFormulario = $payload['datos_formulario'] ?? [];
        if (! is_array($datosFormulario)) {
            $datosFormulario = [];
        }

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
                $cliente,
                $firma,
                $identificadorEnvio,
                $correo,
                $nombre,
                $cedula,
                $celular,
                $abogadoNombre,
                $abogadoCedula,
                $abogadoTarjeta,
                $tipoProceso,
                $area,
                $datosFormulario,
                $archivos
            ) {
                $duplicada = Radicacion::query()->where('identificador_envio', $identificadorEnvio)->lockForUpdate()->first();
                if ($duplicada) {
                    return ['radicacion' => $duplicada, 'firma_texto_guardado' => $firma->nombre];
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
                $radicacion->usuario_id = $cliente->id;
                $radicacion->operador_id = null;
                $radicacion->asesor_id = null;
                $radicacion->firma_id = $firma->id;
                $radicacion->estado = Radicacion::ESTADO_EN_PROCESO;
                $radicacion->tipo_proceso = $tipoProceso;
                $radicacion->area = $area;
                $radicacion->abogado_nombre = $abogadoNombre;
                $radicacion->abogado_cedula = $abogadoCedula;
                $radicacion->abogado_tarjeta_profesional = $abogadoTarjeta;
                $radicacion->titular_nombre = $nombre;
                $radicacion->titular_cedula = $cedula;
                $radicacion->titular_correo = $correo;
                $radicacion->titular_celular = $celular;
                $radicacion->revisar_misma_cedula_otra_firma = $revisar;
                $radicacion->datos_formulario = $datosFormulario;
                $radicacion->identificador_envio = $identificadorEnvio;
                $radicacion->save();

                $this->procesoService->inicializar($radicacion);
                $this->archivoService->guardarDesdeEntrada($radicacion, $archivos);

                $radicacionId = $radicacion->id;
                $firmaNombreCuenta = $firma->nombre;
                $nombreMail = $nombre;
                $cedulaMail = $cedula;
                $correoMail = $correo;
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

                DB::afterCommit(function () use ($radicacionId, $nombreMail, $cedulaMail, $correoMail, $firmaNombreCuenta, $datosFormularioMail, $abogadoNombre, $abogadoCedula, $abogadoTarjeta, $celular) {
                    try {
                        $rad = Radicacion::query()->with(['firma', 'operador', 'asesor', 'archivos'])->find($radicacionId);
                        if ($rad) {
                            $this->enviarCorreoCentro($rad, $nombreMail, $cedulaMail, $correoMail, $firmaNombreCuenta, $datosFormularioMail, $abogadoNombre, $abogadoCedula, $abogadoTarjeta, $celular);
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

                return ['radicacion' => $radicacion, 'firma_texto_guardado' => $firmaNombreCuenta];
            }, 3);

            return [
                'radicacion' => $resultado['radicacion'],
                'creada' => (bool) $resultado['radicacion']->wasRecentlyCreated,
                'firma_texto_guardado' => $resultado['firma_texto_guardado'],
            ];
        } catch (RadicacionRecepcionException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            $existente = Radicacion::query()->where('identificador_envio', $identificadorEnvio)->first();
            if ($existente) {
                return ['radicacion' => $existente, 'creada' => false, 'firma_texto_guardado' => $firma->nombre];
            }
            throw $e;
        }
    }

    /**
     * @param array<string,mixed> $datosFormulario
     */
    private function enviarCorreoCentro(Radicacion $radicacion, string $nombre, string $cedula, string $correo, string $firmaCuenta, array $datosFormulario, string $abogadoNombre = '', string $abogadoCedula = '', string $abogadoTarjeta = '', string $celular = ''): void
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

        try {
            \Illuminate\Support\Facades\Mail::to($destino)->send(new \App\Mail\NuevaRadicacionCentroMail(
                $radicacion,
                $nombre,
                $cedula,
                $correo,
                $tipoTexto,
                $areaTexto,
                $firmaCuenta,
                'Pendiente de asignar operadora y asesor',
                $fechaHora,
                $ip,
                $archivosLista,
                $abogadoNombre,
                $abogadoCedula,
                $abogadoTarjeta,
                $celular,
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
