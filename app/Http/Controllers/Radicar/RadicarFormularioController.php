<?php

namespace App\Http\Controllers\Radicar;

use App\Exceptions\RadicacionRecepcionException;
use App\Http\Controllers\Controller;
use App\Services\RadicacionRecepcionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class RadicarFormularioController extends Controller
{
    public function create(Request $request): View
    {
        return $this->renderFormulario($request);
    }

    public function store(Request $request, RadicacionRecepcionService $recepcion): RedirectResponse|View
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'cedula' => ['required', 'string', 'max:20'],
            'correo' => ['required', 'email', 'max:150'],
            'correo_confirmacion' => ['required', 'same:correo'],
            'tipo_proceso' => ['required', 'string'],
            'area' => ['nullable', 'string'],
            'firma' => ['required', 'string', 'max:80'],
        ], [
            'correo_confirmacion.same' => 'Los correos no coinciden.',
            'correo.email' => 'Escribe un correo electrónico válido.',
        ]);

        $correo = mb_strtolower(trim((string) $request->input('correo')));
        $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('nombre')));
        $cedula = preg_replace('/\D+/', '', (string) $request->input('cedula')) ?? '';
        $firma = trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('firma')));
        $tipoProceso = trim((string) $request->input('tipo_proceso'));
        $area = $request->input('area');
        $area = is_string($area) ? trim($area) : null;
        $area = ($area !== null && $area !== '') ? $area : null;

        $tiposPermitidos = array_keys((array) config('radicacion.tipos_proceso', []));
        if (! in_array($tipoProceso, $tiposPermitidos, true)) {
            return $this->renderFormulario($request, [
                'tipo_proceso' => ['El tipo de proceso no es válido.'],
            ]);
        }

        $areasPermitidas = array_keys((array) config('radicacion.areas', []));
        if ($tipoProceso === 'conciliacion_extrajudicial') {
            if ($area === null || ! in_array($area, $areasPermitidas, true)) {
                return $this->renderFormulario($request, [
                    'area' => ['El área es obligatoria para conciliación extrajudicial.'],
                ]);
            }
        } else {
            $area = null;
        }

        $archivos = $request->file('archivos', []);
        if (! is_array($archivos)) {
            $archivos = [];
        }

        $archivosMeta = [];
        $tmpDir = null;
        $nombreTemporal = 'radicar_'.Str::random(30).'.tmp';

        try {
            $tmpDir = rtrim((string) config('radicacion.archivos.entrada_path', storage_path('app/radicaciones_entrada')), DIRECTORY_SEPARATOR);
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }
            if (! is_dir($tmpDir)) {
                throw new RuntimeException('No existe la carpeta de entrada.');
            }

            $extensionesPermitidas = array_map('strtolower', (array) config('radicacion.archivos.extensiones', []));
            $maxBytes = (int) config('radicacion.archivos.max_bytes', 200 * 1024 * 1024);
            $maxArchivos = (int) config('radicacion.archivos.max_archivos', 20);

            if (count($archivos) > $maxArchivos) {
                return $this->renderFormulario($request, [
                    'archivos' => ["Se permiten como máximo {$maxArchivos} archivos."],
                ]);
            }

            foreach ($archivos as $idx => $file) {
                if (! $file || ! $file->isValid()) {
                    return $this->renderFormulario($request, [
                        'archivos' => ['Uno de los archivos no se pudo leer. Intenta de nuevo.'],
                    ]);
                }
                $original = $file->getClientOriginalName();
                $ext = strtolower((string) $file->getClientOriginalExtension());
                if ($ext === '' || ! in_array($ext, $extensionesPermitidas, true)) {
                    return $this->renderFormulario($request, [
                        'archivos' => ["El archivo «{$original}» tiene una extensión no permitida."],
                    ]);
                }
                if ($file->getSize() === false || $file->getSize() === null) {
                    return $this->renderFormulario($request, [
                        'archivos' => ['No se pudo leer el tamaño de un archivo. Intenta de nuevo.'],
                    ]);
                }
                if ($file->getSize() > $maxBytes) {
                    $limiteMb = (int) round($maxBytes / (1024 * 1024));
                    return $this->renderFormulario($request, [
                        'archivos' => ["«{$original}» supera el límite de {$limiteMb} MB."],
                    ]);
                }
                $hash = hash_file('sha256', $file->getRealPath());
                if (! is_string($hash) || strlen($hash) !== 64) {
                    return $this->renderFormulario($request, [
                        'archivos' => ['No se pudo calcular la huella de un archivo.'],
                    ]);
                }

                $base = pathinfo($original, PATHINFO_FILENAME);
                $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', $base) ?: 'archivo';
                $nombreSeguro = Str::limit($base, 120, '').'.'.$ext;
                $destino = $tmpDir.DIRECTORY_SEPARATOR.$nombreSeguro;
                $n = 1;
                while (file_exists($destino)) {
                    $destino = $tmpDir.DIRECTORY_SEPARATOR.$base.'_'.$n.'.'.$ext;
                    $nombreSeguro = pathinfo($destino, PATHINFO_BASENAME);
                    $n++;
                }
                $file->move($tmpDir, $nombreSeguro);

                $archivosMeta[] = [
                    'nombre' => $nombreSeguro,
                    'tamano' => (int) $file->getSize(),
                    'tipo' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
                    'sha256' => strtolower($hash),
                ];
            }

            $payload = [
                'identificador_envio' => (string) Str::uuid(),
                config('radicacion.campos_sistema.nombre', 'nombre') => $nombre,
                config('radicacion.campos_sistema.cedula', 'cedula') => $cedula,
                config('radicacion.campos_sistema.correo', 'correo') => $correo,
                config('radicacion.campos_sistema.firma', 'firma') => $firma,
                config('radicacion.campos_sistema.tipo_proceso', 'tipo_proceso') => $tipoProceso,
                config('radicacion.campos_sistema.area', 'area') => $area,
                'archivos' => $archivosMeta,
            ];

            $resultado = $recepcion->recibir($payload);
            $rad = $resultado['radicacion'];

            $request->session()->flash('radicar_ok', [
                'numero' => $rad->numero,
                'firma' => $rad->firma?->nombre ?? $firma,
                'correo' => $correo,
            ]);

            return redirect()->route('radicaciones.radicar.create');
        } catch (RadicacionRecepcionException $e) {
            $errores = $e->errores();
            $mapeados = [];
            foreach ($errores as $campo => $msgs) {
                $mapeados[$campo === 'correo' ? 'correo' : $campo] = is_array($msgs) ? $msgs : [$msgs];
            }
            if ($mapeados === []) {
                $mapeados['general'] = [$e->getMessage()];
            }
            return $this->renderFormulario($request, $mapeados, 422);
        } catch (\Throwable $e) {
            report($e);
            return $this->renderFormulario($request, [
                'general' => ['No pudimos enviar el formulario. Inténtalo de nuevo en unos minutos.'],
            ], 500);
        } finally {
            foreach ($archivosMeta as $am) {
                $rutaTmp = $tmpDir ? ($tmpDir.DIRECTORY_SEPARATOR.$am['nombre']) : null;
                if ($rutaTmp && file_exists($rutaTmp)) {
                    @unlink($rutaTmp);
                }
            }
        }
    }

    /**
     * @param array<string, array<int,string>|string> $errores
     */
    private function renderFormulario(Request $request, array $errores = [], int $status = 200): \Illuminate\Contracts\View\View
    {
        $confirmacion = $request->session()->pull('radicar_ok');

        $datos = [
            'nombre' => (string) old('nombre', ''),
            'cedula' => (string) old('cedula', ''),
            'correo' => (string) old('correo', ''),
            'correo_confirmacion' => (string) old('correo_confirmacion', ''),
            'tipo_proceso' => (string) old('tipo_proceso', ''),
            'area' => (string) old('area', ''),
            'firma' => (string) old('firma', ''),
        ];

        if ($request->isMethod('get') && $confirmacion === null) {
            $datos = [
                'nombre' => '',
                'cedula' => '',
                'correo' => '',
                'correo_confirmacion' => '',
                'tipo_proceso' => '',
                'area' => '',
                'firma' => '',
            ];
        }

        $tiposProceso = (array) config('radicacion.tipos_proceso', []);
        $areasProceso = (array) config('radicacion.areas', []);
        $maxArchivos = (int) config('radicacion.archivos.max_archivos', 20);
        $maxTotal = (int) config('radicacion.archivos.max_bytes', 200 * 1024 * 1024);
        $maxPorArchivo = (int) config('radicacion.archivos.max_bytes', 200 * 1024 * 1024);
        $extensiones = array_values(array_map('strtolower', (array) config('radicacion.archivos.extensiones', [])));

        $erroresNormalizados = [];
        foreach ($errores as $k => $v) {
            $erroresNormalizados[$k] = is_array($v) ? $v : [$v];
        }

        return view('radicar.formulario', [
            'datos' => $datos,
            'errores' => $erroresNormalizados,
            'confirmacion' => $confirmacion,
            'tiposProceso' => $tiposProceso,
            'areasProceso' => $areasProceso,
            'maxArchivos' => $maxArchivos,
            'maxTotal' => $maxTotal,
            'maxPorArchivo' => $maxPorArchivo,
            'extensiones' => $extensiones,
        ])->with('status', $status);
    }
}
