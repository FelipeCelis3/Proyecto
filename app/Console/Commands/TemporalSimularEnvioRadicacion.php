<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * TEMPORAL: simula el envío firmado de una radicación desde la otra página.
 * Eliminar cuando la página externa real esté conectada.
 */
class TemporalSimularEnvioRadicacion extends Command
{
    protected $signature = 'radicaciones:simular-envio
        {--correo=usuario.prueba@correo.com : Correo del usuario}
        {--nombre=Usuario Prueba : Nombre del titular}
        {--cedula=1234567890 : Cédula del titular}
        {--firma=Firma de prueba : Nombre de la firma (existente o nueva) que decide la operadora}
        {--tipo= : Tipo de proceso}
        {--tipo-tramite=conciliacion_extrajudicial : conciliacion_extrajudicial o insolvencia}
        {--area-tramite=judicial : penal, judicial o familiar (insolvencia la ignora)}
        {--identificador= : Identificador único de envío}
        {--url= : URL completa del endpoint; por defecto APP_URL/api/radicaciones/recepcion}
        {--interno : Despacha la petición dentro de la app sin HTTP externo}';

    protected $description = '[TEMPORAL] Simula el envío firmado de una radicación desde la otra página.';

    public function handle(): int
    {
        $camposSistema = config('radicacion.campos_sistema', []);
        $campoCorreo = (string) ($camposSistema['correo'] ?? 'correo');
        $campoNombre = (string) ($camposSistema['nombre'] ?? 'nombre');
        $campoCedula = (string) ($camposSistema['cedula'] ?? 'cedula');
        $campoFirma = (string) ($camposSistema['firma'] ?? 'firma');
        $campoTipo = (string) ($camposSistema['tipo_proceso'] ?? 'tipo_proceso');
        $campoTipoTramite = (string) ($camposSistema['tipo_tramite'] ?? 'tipo_tramite');
        $campoAreaTramite = (string) ($camposSistema['area_tramite'] ?? 'area_tramite');

        $tipoTramite = (string) ($this->option('tipo-tramite') ?: 'conciliacion_extrajudicial');
        $areaTramite = $tipoTramite === 'insolvencia'
            ? null
            : ((string) ($this->option('area-tramite') ?: 'judicial'));

        $payload = [
            'identificador_envio' => $this->option('identificador') ?: (string) Str::uuid(),
            $campoNombre => $this->option('nombre'),
            $campoCorreo => $this->option('correo'),
            $campoCedula => $this->option('cedula'),
            $campoFirma => $this->option('firma'),
            $campoTipoTramite => $tipoTramite,
            $campoAreaTramite => $areaTramite,
        ];

        if ($this->option('tipo')) {
            $payload[$campoTipo] = $this->option('tipo');
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $secreto = (string) config('radicacion.webhook_secret', '');
        $firma = hash_hmac('sha256', $json, $secreto);
        $header = (string) config('radicacion.webhook_header', 'X-Radicacion-Firma');

        $url = $this->option('url') ?: rtrim((string) config('app.url'), '/').'/api/radicaciones/recepcion';

        $this->line('URL: '.$url);
        $this->line('Payload: '.$json);
        $this->line('Firma: sha256='.$firma);

        if ($this->option('interno')) {
            $request = \Illuminate\Http\Request::create($url, 'POST', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_'.strtoupper(str_replace('-', '_', $header)) => 'sha256='.$firma,
            ], $json);

            $response = app()->handle($request);
            $this->line('Status: '.$response->getStatusCode());
            $this->line((string) $response->getContent());

            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300
                ? self::SUCCESS
                : self::FAILURE;
        }

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            $header => 'sha256='.$firma,
        ])->withBody($json, 'application/json')->post($url);

        $this->line('Status: '.$response->status());
        $this->line($response->body());

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
