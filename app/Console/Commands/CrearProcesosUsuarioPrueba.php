<?php

namespace App\Console\Commands;

use App\Models\Firma;
use App\Models\Radicacion;
use App\Models\User;
use App\Services\RadicacionRecepcionService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CrearProcesosUsuarioPrueba extends Command
{
    protected $signature = 'app:crear-procesos-usuario-prueba {--user-id=1 : ID del usuario (cliente) de prueba}';

    protected $description = 'Crea 3 procesos (radicaciones) de prueba para el usuario indicado usando el flujo de recepción.';

    public function handle(RadicacionRecepcionService $servicio): int
    {
        $userId = (int) $this->option('user-id');
        $usuario = User::query()->with('firma')->find($userId);

        if (! $usuario) {
            $this->error("No existe usuario con id {$userId}.");

            return self::FAILURE;
        }

        $firma = $usuario->firma;
        if (! $firma instanceof Firma) {
            $this->error("El usuario {$userId} no tiene firma asociada (firma_id).");

            return self::FAILURE;
        }

        $nombre = $usuario->nombre ?: $firma->nombre;
        $correo = $usuario->correo_acceso ?: $usuario->correo;
        $cedula = preg_replace('/\D+/', '', (string) ($usuario->cedula ?? '')) ?: '123456789';

        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $correo = 'usuario.prueba+'.Str::lower(Str::random(6)).'@correo.prueba';
        }

        $procesos = [
            [
                'tipo_proceso' => Radicacion::TIPO_INSOLVENCIA_PERSONA_NATURAL,
                'area' => null,
            ],
            [
                'tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL,
                'area' => 'laboral',
            ],
            [
                'tipo_proceso' => Radicacion::TIPO_INSOLVENCIA_PERSONA_NO_NATURAL,
                'area' => null,
            ],
        ];

        $this->info("Creando 3 procesos para: {$usuario->nombre} (ID {$usuario->id}), firma: {$firma->nombre}");

        foreach ($procesos as $i => $datos) {
            $n = $i + 1;
            $payload = [
                'identificador_envio' => (string) Str::uuid(),
                'nombre' => $nombre,
                'cedula' => $cedula,
                'correo' => $correo,
                'firma' => $firma->nombre,
                'tipo_proceso' => $datos['tipo_proceso'],
                'area' => $datos['area'],
                'archivos' => [],
                'datos_formulario' => [
                    'origen' => 'comando_prueba',
                    'nota' => "Proceso de prueba #{$n}",
                ],
            ];

            try {
                $resultado = $servicio->procesarRadicacion($payload);
                $rad = $resultado['radicacion'];
                $this->line("  [{$n}] OK: {$rad->numero} ({$rad->tipo_proceso}".($rad->area ? ", {$rad->area}" : '').')');
            } catch (\Throwable $e) {
                $this->error("  [{$n}] ERROR: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        $this->info('Listo.');

        return self::SUCCESS;
    }
}
