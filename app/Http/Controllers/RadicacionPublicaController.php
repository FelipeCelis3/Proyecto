<?php

namespace App\Http\Controllers;

use App\Exceptions\RadicacionRecepcionException;
use App\Services\RadicacionClienteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RadicacionPublicaController extends Controller
{
    public const MENSAJE_POST_SIZE = 'Los archivos superan el tamaño máximo permitido';

    public function create(Request $request): View
    {
        $this->purgaIdempotenciaExpirada($request);

        if (! $request->session()->has('radicacion_publica_uuid')) {
            $request->session()->put('radicacion_publica_uuid', (string) Str::uuid());
        }

        return $this->renderFormulario($request);
    }

    public function store(Request $request, RadicacionClienteService $servicio): RedirectResponse|JsonResponse
    {
        $config = $this->configFormulario();

        $honeypot = trim((string) $request->input('sitio_web', ''));
        if ($honeypot !== '') {
            return $this->respuestaBot($request);
        }

        $ip = $request->ip() ?? '0.0.0.0';
        $rateKey = 'radicacion_publica_ip:'.sha1($ip);
        $maxPorHora = (int) ($config['rate_limit_por_hora'] ?? 5);
        if (RateLimiter::tooManyAttempts($rateKey, $maxPorHora)) {
            $segundos = RateLimiter::availableIn($rateKey);
            $minutos = (int) ceil(max(1, $segundos) / 60);

            return $this->respuestaErrorValidacion(
                $request,
                ['general' => ['Has enviado demasiadas solicitudes. Intenta de nuevo en aproximadamente '.$minutos.' minuto(s).']],
                429
            );
        }

        $uuidSesion = (string) $request->session()->get('radicacion_publica_uuid', '');
        $uuidEnviado = trim((string) $request->input('formulario_uuid', ''));
        if ($uuidSesion === '' || $uuidEnviado === '' || ! hash_equals($uuidSesion, $uuidEnviado)) {
            return $this->respuestaErrorValidacion(
                $request,
                ['general' => ['La sesión del formulario expiró o no es válida. Recarga la página e inténtalo de nuevo.']],
                419
            );
        }

        $idemKey = 'radicacion_publica_uuid:'.sha1($uuidEnviado);
        $procesado = Cache::get($idemKey);
        if (is_array($procesado)) {
            return $this->respuestaExitoIdempotente($request, $procesado);
        }

        try {
            $validado = $this->validarPeticion($request, $config);
        } catch (ValidationException $e) {
            return $this->respuestaErrorValidacion($request, $e->errors(), 422);
        }

        $nombre = $this->normalizaEspacios((string) ($validado['nombre'] ?? ''));
        $cedula = preg_replace('/\D+/', '', (string) ($validado['cedula'] ?? '')) ?? '';
        $correo = mb_strtolower(trim((string) ($validado['correo'] ?? '')), 'UTF-8');

        $tipoProceso = (string) ($validado['tipo_proceso'] ?? '');
        $area = null;
        if ($tipoProceso === 'conciliacion_extrajudicial') {
            $area = (string) ($validado['area'] ?? '');
        }

        $archivos = $request->file('archivos', []);
        if (! is_array($archivos)) {
            $archivos = [$archivos];
        }
        $archivos = array_values(array_filter($archivos, fn ($f) => $f !== null && $f->isValid()));

        try {
            $resultado = $servicio->crearDesdeCliente($request->user(), [
                'identificador_envio' => $uuidEnviado,
                'ip' => $ip,
                'abogado_nombre' => $this->normalizaEspacios((string) ($validado['abogado_nombre'] ?? '')),
                'abogado_cedula' => preg_replace('/\D+/', '', (string) ($validado['abogado_cedula'] ?? '')) ?? '',
                'abogado_tarjeta_profesional' => trim((string) ($validado['abogado_tarjeta_profesional'] ?? '')),
                'nombre' => $nombre,
                'cedula' => $cedula,
                'correo' => $correo,
                'celular' => trim((string) ($validado['celular'] ?? '')),
                'tipo_proceso' => $tipoProceso,
                'area' => $area,
                'archivos' => $archivos,
                'datos_formulario' => [
                    'origen' => 'formulario_cliente',
                    'uuid_envio' => $uuidEnviado,
                    'user_agent' => $request->userAgent(),
                ],
            ]);
        } catch (RadicacionRecepcionException $e) {
            return $this->respuestaErrorValidacion($request, $e->errores ?? [], $e->status ?? 422);
        } catch (\Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return $this->respuestaErrorValidacion(
                    $request,
                    ['general' => ['No pudimos procesar tu solicitud. Intenta de nuevo en unos minutos.']],
                    500
                );
            }

            return redirect()->route('radicacion.publica.create')
                ->withInput($request->except(['archivos', 'sitio_web', 'formulario_uuid']))
                ->with('radicacion_publica_error', 'No pudimos procesar tu solicitud. Intenta de nuevo en unos minutos.');
        }

        RateLimiter::hit($rateKey, 3600);

        $payloadConfirmacion = [
            'numero' => $resultado['radicacion']->numero,
            'firma' => $resultado['firma_texto_guardado'] ?? '',
        ];

        Cache::put($idemKey, $payloadConfirmacion, now()->addHours((int) ($config['idempotencia_ttl_horas'] ?? 24)));

        $request->session()->forget('radicacion_publica_uuid');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'numero_radicado' => $payloadConfirmacion['numero'],
                'firma' => $payloadConfirmacion['firma'],
                'mensaje' => 'Tu solicitud fue recibida. El centro se comunicará contigo.',
            ]);
        }

        $mensaje = (string) config('radicacion.mensaje_exito_cliente', 'Tu solicitud fue enviada. Tu número de radicado es :numero. El centro la revisará y te asignará una operadora.');
        $mensaje = str_replace(':numero', $payloadConfirmacion['numero'], $mensaje);

        return redirect()->route('radicaciones.index', ['radicacion' => $resultado['radicacion']->id])->with('estado', $mensaje);
    }

    private function respuestaBot(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'mensaje' => 'Solicitud recibida.'], 200);
        }

        return redirect()->route('radicacion.publica.create');
    }

    /**
     * @param array<string, array<int, string>> $errores
     */
    private function respuestaErrorValidacion(Request $request, array $errores, int $status): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'errores' => $errores], $status);
        }

        return redirect()->route('radicacion.publica.create')
            ->withInput($request->except(['archivos', 'sitio_web', 'formulario_uuid']))
            ->withErrors($errores)
            ->with('radicacion_errores', $errores);
    }

    /**
     * @param array{numero:string,firma:string} $payload
     */
    private function respuestaExitoIdempotente(Request $request, array $payload): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'numero_radicado' => $payload['numero'],
                'firma' => $payload['firma'],
                'mensaje' => 'Tu solicitud fue recibida. El centro se comunicará contigo para entregarte tu acceso.',
            ]);
        }

        $mensaje = (string) config('radicacion.mensaje_exito_cliente', 'Tu solicitud fue enviada. Tu número de radicado es :numero. El centro la revisará y te asignará una operadora.');
        $mensaje = str_replace(':numero', $payload['numero'], $mensaje);
        $id = $this->buscarIdPorNumero($payload['numero']);

        return redirect()->route('radicaciones.index', $id ? ['radicacion' => $id] : [])
            ->with('estado', $mensaje);
    }

    private function renderFormulario(Request $request): View
    {
        $config = $this->configFormulario();
        $confirmacion = $request->session()->pull('radicar_ok');
        $errorPublico = (string) $request->session()->pull('radicacion_publica_error', '');
        $erroresSesion = $request->session()->pull('radicacion_errores', []);
        $errorValidacion = $request->session()->get('errors');
        if ($errorValidacion && method_exists($errorValidacion, 'messages')) {
            foreach ($errorValidacion->messages() as $campo => $mensajes) {
                if (! isset($erroresSesion[$campo])) {
                    $erroresSesion[$campo] = $mensajes;
                }
            }
        }
        if ($request->query('error') === 'post_size') {
            if (isset($erroresSesion['archivos']) && ! is_array($erroresSesion['archivos'])) {
                $erroresSesion['archivos'] = [$erroresSesion['archivos']];
            }
            $erroresSesion['archivos'][] = self::MENSAJE_POST_SIZE;
        }

        $datos = [
            'abogado_nombre' => (string) old('abogado_nombre', ''),
            'abogado_cedula' => (string) old('abogado_cedula', ''),
            'abogado_tarjeta_profesional' => (string) old('abogado_tarjeta_profesional', ''),
            'nombre' => (string) old('nombre', ''),
            'cedula' => (string) old('cedula', ''),
            'correo' => (string) old('correo', ''),
            'correo_confirmacion' => (string) old('correo_confirmacion', ''),
            'celular' => (string) old('celular', ''),
            'tipo_proceso' => (string) old('tipo_proceso', ''),
            'area' => (string) old('area', ''),
        ];

        if ($request->isMethod('get') && $confirmacion === null && empty($erroresSesion) && $errorPublico === '') {
            $datos = array_fill_keys(array_keys($datos), '');
        }

        $errores = [];
        foreach ($erroresSesion as $k => $v) {
            $errores[$k] = is_array($v) ? $v : [$v];
        }

        return view('radicacion.publica', [
            'datos' => $datos,
            'errores' => $errores,
            'configFormulario' => $config,
            'uuidFormulario' => (string) $request->session()->get('radicacion_publica_uuid', ''),
            'radicacionPublicaError' => $errorPublico,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function configFormulario(): array
    {
        return (array) config('formulario_radicacion', []);
    }

    /**
     * @return array<string, mixed>
     */
    private function validarPeticion(Request $request, array $config): array
    {
        $reglas = [
            'abogado_nombre' => ['required', 'string', 'min:3', 'max:180', 'regex:/^[\pL\pM\.\'\- ]+$/u'],
            'abogado_cedula' => ['required', 'string', 'regex:/^[0-9 .\-]+$/', 'regex:/^\d{6,12}$/'],
            'abogado_tarjeta_profesional' => ['required', 'string', 'min:3', 'max:80'],
            'nombre' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\pM\.\'\- ]+$/u'],
            'cedula' => ['required', 'string', 'regex:/^[0-9 .\-]+$/', 'regex:/^\d{6,12}$/'],
            'correo' => ['required', 'email:rfc', 'max:150'],
            'correo_confirmacion' => ['required', 'email:rfc', 'max:150', 'same:correo'],
            'celular' => ['required', 'string', 'regex:/^[0-9 .\-]{7,30}$/'],
            'tipo_proceso' => ['required', 'string', 'in:insolvencia_persona_natural,insolvencia_persona_no_natural,conciliacion_extrajudicial'],
            'area' => ['nullable', 'string', 'in:laboral,civil_comercial,familia,penal'],
            'formulario_uuid' => ['required', 'string', 'uuid'],
        ];

        $mensajes = [
            'abogado_nombre.required' => 'Escribe el nombre del abogado.',
            'abogado_nombre.min' => 'El nombre del abogado debe tener al menos 3 caracteres.',
            'abogado_nombre.max' => 'El nombre del abogado no puede superar 180 caracteres.',
            'abogado_nombre.regex' => 'El nombre del abogado contiene caracteres no permitidos.',
            'abogado_cedula.required' => 'Escribe la cédula del abogado.',
            'abogado_cedula.regex' => 'La cédula del abogado debe tener entre 6 y 12 dígitos (puedes usar puntos o guiones).',
            'abogado_tarjeta_profesional.required' => 'Escribe el número de tarjeta profesional.',
            'abogado_tarjeta_profesional.min' => 'El número de tarjeta profesional debe tener al menos 3 caracteres.',
            'abogado_tarjeta_profesional.max' => 'El número de tarjeta profesional no puede superar 80 caracteres.',
            'nombre.required' => 'Escribe el nombre del cliente.',
            'nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.max' => 'El nombre no puede superar 120 caracteres.',
            'nombre.regex' => 'El nombre contiene caracteres no permitidos.',
            'cedula.required' => 'Escribe tu cédula.',
            'cedula.regex' => 'La cédula debe tener entre 6 y 12 dígitos (puedes usar puntos o guiones).',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
            'correo.max' => 'El correo no puede superar 150 caracteres.',
            'correo_confirmacion.required' => 'Confirma tu correo electrónico.',
            'correo_confirmacion.email' => 'El correo de confirmación no es válido.',
            'correo_confirmacion.same' => 'Los correos electrónicos no coinciden.',
            'celular.required' => 'Escribe tu número de celular.',
            'celular.regex' => 'Escribe un número de celular válido.',
            'tipo_proceso.required' => 'Selecciona el tipo de proceso.',
            'tipo_proceso.in' => 'Selecciona un tipo de proceso válido.',
            'area.in' => 'Selecciona un área válida.',
            'formulario_uuid.required' => 'Recarga la página e inténtalo de nuevo.',
            'formulario_uuid.uuid' => 'Recarga la página e inténtalo de nuevo.',
        ];

        $archivosCfg = (array) ($config['archivos'] ?? []);
        $opcional = (bool) ($archivosCfg['opcional'] ?? false);
        $maxTotalKb = (int) ceil(((int) ($archivosCfg['max_total_bytes'] ?? 0)) / 1024);
        $maxArchivoKb = (int) ceil(((int) ($archivosCfg['max_archivo_bytes'] ?? 0)) / 1024);
        $exts = (array) ($archivosCfg['extensiones'] ?? []);
        $mimes = $this->mimesDesdeConfig($archivosCfg);

        if ($opcional && ! $request->hasFile('archivos')) {
            $reglas['archivos'] = ['nullable', 'array', 'max:20'];
        } else {
            $reglas['archivos'] = ['required', 'array', 'min:1', 'max:20'];
        }
        $reglas['archivos.*'] = array_filter([
            'file',
            'max:'.$maxArchivoKb,
            $mimes !== '' ? 'mimetypes:'.$mimes : null,
            ! empty($exts) ? 'mimes:'.implode(',', $exts) : null,
        ]);

        $mensajes['archivos.required'] = 'Adjunta al menos un archivo.';
        $mensajes['archivos.array'] = 'Formato de archivos no válido.';
        $mensajes['archivos.min'] = 'Adjunta al menos un archivo.';
        $mensajes['archivos.max'] = 'Puedes adjuntar máximo 20 archivos.';
        $mensajes['archivos.*.file'] = 'Uno de los archivos no es válido.';
        $mensajes['archivos.*.max'] = 'Uno de los archivos supera el tamaño permitido.';
        $mensajes['archivos.*.mimetypes'] = 'Uno de los archivos tiene un tipo no permitido.';
        $mensajes['archivos.*.mimes'] = 'Uno de los archivos tiene una extensión no permitida.';

        $validado = $request->validate($reglas, $mensajes);

        $tipoProceso = (string) ($validado['tipo_proceso'] ?? '');
        if ($tipoProceso !== 'conciliacion_extrajudicial') {
            $validado['area'] = null;
        } else {
            if (! in_array((string) ($validado['area'] ?? ''), ['laboral', 'civil_comercial', 'familia', 'penal'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'area' => ['Selecciona el área del proceso.'],
                ]);
            }
        }

        $archivos = $request->file('archivos', []);
        if (! is_array($archivos)) {
            $archivos = [$archivos];
        }
        $archivos = array_values(array_filter($archivos, fn ($f) => $f !== null && $f->isValid()));
        $total = 0;
        foreach ($archivos as $f) {
            $total += (int) $f->getSize();
        }
        $maxTotal = (int) ($archivosCfg['max_total_bytes'] ?? 0);
        if ($maxTotal > 0 && $total > $maxTotal) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'archivos' => ['El tamaño total de los archivos supera el límite permitido (200 MB).'],
            ]);
        }

        return $validado;
    }

    /**
     * @param array<string, mixed> $archivosCfg
     */
    private function mimesDesdeConfig(array $archivosCfg): string
    {
        $mimes = (array) ($archivosCfg['mimes'] ?? []);
        $flat = [];
        foreach ($mimes as $lista) {
            if (! is_array($lista)) {
                continue;
            }
            foreach ($lista as $mime) {
                $mime = strtolower(trim((string) $mime));
                if ($mime !== '') {
                    $flat[] = $mime;
                }
            }
        }
        $flat = array_values(array_unique($flat));

        return implode(',', $flat);
    }

    private function normalizaEspacios(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', trim($valor)) ?? trim($valor);
    }

    private function buscarIdPorNumero(string $numero): ?int
    {
        $numero = trim($numero);
        if ($numero === '') {
            return null;
        }
        $id = \App\Models\Radicacion::query()->where('numero', $numero)->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function purgaIdempotenciaExpirada(Request $request): void
    {
        // Cache TTL maneja expiración; no se requiere limpieza manual aquí.
    }
}
