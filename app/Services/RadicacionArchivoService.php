<?php

namespace App\Services;

use App\Exceptions\RadicacionRecepcionException;
use App\Models\Radicacion;
use App\Models\RadicacionArchivo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RadicacionArchivoService
{
    public const DISCO = 'local';

    /**
     * @param array<int, UploadedFile|array<string,mixed>> $archivos
     */
    public function guardarDesdeEntrada(Radicacion $radicacion, array $archivos): void
    {
        if ($archivos === []) {
            return;
        }

        if ($this->contieneUploadedFiles($archivos)) {
            $this->guardarDesdeUploads($radicacion, $archivos);

            return;
        }

        $this->guardarDesdeMetadatosEntrada($radicacion, $archivos);
    }

    /**
     * @param array<int, mixed> $archivos
     */
    private function contieneUploadedFiles(array $archivos): bool
    {
        foreach ($archivos as $a) {
            if ($a instanceof UploadedFile) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, UploadedFile> $archivos
     */
    private function guardarDesdeUploads(Radicacion $radicacion, array $archivos): void
    {
        $cfg = (array) config('radicacion.archivos', []);
        $maxBytes = (int) ($cfg['max_bytes'] ?? 200 * 1024 * 1024);
        $maxArchivos = (int) ($cfg['max_archivos'] ?? 20);
        $extensiones = array_map('strtolower', (array) ($cfg['extensiones'] ?? []));

        if (count($archivos) > $maxArchivos) {
            throw RadicacionRecepcionException::conEstado(
                'Se recibieron demasiados archivos adjuntos.',
                422,
                ['archivos' => ["Se permiten como máximo {$maxArchivos} archivos."]]
            );
        }

        $total = 0;
        foreach ($archivos as $f) {
            if (! $f instanceof UploadedFile || ! $f->isValid()) {
                throw RadicacionRecepcionException::conEstado(
                    'Uno de los archivos adjuntos no es válido.',
                    422,
                    ['archivos' => ['Uno de los archivos adjuntos no es válido.']]
                );
            }
            $total += (int) $f->getSize();
        }
        if ($total > $maxBytes) {
            throw RadicacionRecepcionException::conEstado(
                'El tamaño total de los archivos supera el límite permitido.',
                422,
                ['archivos' => ['El tamaño total de los archivos supera el límite permitido (200 MB).']]
            );
        }

        $disco = Storage::disk(self::DISCO);
        foreach ($archivos as $f) {
            $original = $f->getClientOriginalName();
            if (! $this->nombreSeguro($original)) {
                throw RadicacionRecepcionException::conEstado(
                    'El nombre de un archivo adjunto no es válido.',
                    422,
                    ['archivos' => ['El nombre de un archivo no es válido.']]
                );
            }
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if ($ext === '' || ! in_array($ext, $extensiones, true)) {
                throw RadicacionRecepcionException::conEstado(
                    'El tipo de un archivo adjunto no está permitido.',
                    422,
                    ['archivos' => ['La extensión del archivo no está permitida.']]
                );
            }
            $tamano = (int) $f->getSize();
            if ($tamano > $maxBytes) {
                throw RadicacionRecepcionException::conEstado(
                    'Uno de los archivos adjuntos supera el tamaño permitido.',
                    422,
                    ['archivos' => ['Uno de los archivos supera el tamaño permitido.']]
                );
            }
            $mime = strtolower((string) $f->getMimeType());
            $rutaTemp = $f->getRealPath();
            if (! is_string($rutaTemp) || $rutaTemp === '' || ! is_file($rutaTemp)) {
                throw RadicacionRecepcionException::conEstado(
                    'No se pudo leer uno de los archivos adjuntos.',
                    422,
                    ['archivos' => ['No se pudo leer uno de los archivos adjuntos.']]
                );
            }
            $hash = hash_file('sha256', $rutaTemp);
            if (! is_string($hash) || strlen($hash) !== 64) {
                throw RadicacionRecepcionException::conEstado(
                    'No se pudo calcular la huella de un archivo.',
                    422,
                    ['archivos' => ['No se pudo procesar la huella del archivo.']]
                );
            }

            $nombreAlmacenado = Str::random(40).'.'.$ext;
            $rutaRelativa = $this->rutaDestino($radicacion, $nombreAlmacenado);
            $disco->makeDirectory(dirname($rutaRelativa));
            $contenido = file_get_contents($rutaTemp);
            if ($contenido === false) {
                throw RadicacionRecepcionException::conEstado(
                    'No se pudo leer uno de los archivos adjuntos.',
                    422,
                    ['archivos' => ['No se pudo leer uno de los archivos adjuntos.']]
                );
            }
            $disco->put($rutaRelativa, $contenido);

            $destinoAbs = $disco->path($rutaRelativa);
            $hashDestino = hash_file('sha256', $destinoAbs);
            if (! is_string($hashDestino) || ! hash_equals($hash, $hashDestino)) {
                try {
                    $disco->delete($rutaRelativa);
                } catch (\Throwable) {
                    // ignore
                }
                throw RadicacionRecepcionException::conEstado(
                    'La huella de un archivo adjunto no coincide.',
                    422,
                    ['archivos' => ['La huella SHA-256 no coincide con el archivo guardado.']]
                );
            }

            RadicacionArchivo::query()->create([
                'radicacion_id' => $radicacion->id,
                'nombre_original' => $original,
                'nombre_almacenado' => $nombreAlmacenado,
                'ruta' => $rutaRelativa,
                'tamano' => $tamano,
                'mime' => $mime !== '' ? $mime : 'application/octet-stream',
                'hash_sha256' => $hash,
            ]);
        }
    }

    /**
     * @param array<int, array<string,mixed>> $archivos
     */
    private function guardarDesdeMetadatosEntrada(Radicacion $radicacion, array $archivos): void
    {
        $validados = $this->validar($archivos);
        $movidos = [];

        try {
            foreach ($validados as $archivo) {
                $nombreAlmacenado = Str::random(40).'.'.$archivo['extension'];
                $rutaRelativa = $this->rutaDestino($radicacion, $nombreAlmacenado);

                $disco = Storage::disk(self::DISCO);
                $disco->makeDirectory(dirname($rutaRelativa));
                $destino = $disco->path($rutaRelativa);

                $this->mover($archivo['origen'], $destino);
                $movidos[] = ['destino' => $destino, 'origen' => $archivo['origen']];

                $hashDestino = hash_file('sha256', $destino);
                if (! is_string($hashDestino) || ! hash_equals($archivo['hash'], $hashDestino)) {
                    throw RadicacionRecepcionException::conEstado(
                        'La huella de un archivo adjunto no coincide.',
                        422,
                        ['archivos' => ['La huella SHA-256 no coincide con el archivo guardado.']]
                    );
                }

                RadicacionArchivo::query()->create([
                    'radicacion_id' => $radicacion->id,
                    'nombre_original' => $archivo['nombre'],
                    'nombre_almacenado' => $nombreAlmacenado,
                    'ruta' => $rutaRelativa,
                    'tamano' => $archivo['tamano'],
                    'mime' => $archivo['mime'],
                    'hash_sha256' => $archivo['hash'],
                ]);
            }
        } catch (\Throwable $e) {
            $this->restaurar($movidos);

            if ($e instanceof RadicacionRecepcionException) {
                throw $e;
            }

            throw RadicacionRecepcionException::conEstado(
                'No fue posible guardar los archivos adjuntos. Intente más tarde.',
                503
            );
        }
    }

    /**
     * @param array<int,mixed> $archivos
     * @return array<int,array{nombre:string,origen:string,tamano:int,mime:string,hash:string,extension:string}>
     */
    private function validar(array $archivos): array
    {
        $config = (array) config('radicacion.archivos', []);
        $entrada = rtrim((string) ($config['entrada_path'] ?? storage_path('app/radicaciones_entrada')), DIRECTORY_SEPARATOR);
        $maxBytes = (int) ($config['max_bytes'] ?? 200 * 1024 * 1024);
        $maxArchivos = (int) ($config['max_archivos'] ?? 20);
        $extensiones = array_map('strtolower', (array) ($config['extensiones'] ?? []));
        $mimesPeligrosos = array_map('strtolower', (array) ($config['mimes_peligrosos'] ?? []));

        if (count($archivos) > $maxArchivos) {
            throw RadicacionRecepcionException::conEstado(
                'Se recibieron demasiados archivos adjuntos.',
                422,
                ['archivos' => ["Se permiten como máximo {$maxArchivos} archivos."]]
            );
        }

        $validados = [];

        foreach (array_values($archivos) as $indice => $metadatos) {
            $campo = "archivos.{$indice}";

            if (! is_array($metadatos)) {
                throw RadicacionRecepcionException::conEstado(
                    'Los datos de un archivo adjunto no son válidos.',
                    422,
                    [$campo => ['Los datos del archivo no son válidos.']]
                );
            }

            $nombre = (string) ($metadatos['nombre'] ?? '');
            if (! $this->nombreSeguro($nombre)) {
                throw RadicacionRecepcionException::conEstado(
                    'El nombre de un archivo adjunto no es válido.',
                    422,
                    ["{$campo}.nombre" => ['El nombre del archivo no es válido.']]
                );
            }

            $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            if ($extension === '' || ! in_array($extension, $extensiones, true)) {
                throw RadicacionRecepcionException::conEstado(
                    'El tipo de un archivo adjunto no está permitido.',
                    422,
                    ["{$campo}.nombre" => ['La extensión del archivo no está permitida.']]
                );
            }

            $origen = $entrada.DIRECTORY_SEPARATOR.$nombre;
            if (! is_file($origen) || ! is_readable($origen)) {
                throw RadicacionRecepcionException::conEstado(
                    'No se encontró uno de los archivos adjuntos en la carpeta de entrada.',
                    422,
                    ["{$campo}.nombre" => ['El archivo no se encontró en la carpeta de entrada.']]
                );
            }

            $tamanoReal = (int) filesize($origen);
            $tamanoDeclarado = filter_var($metadatos['tamano'] ?? null, FILTER_VALIDATE_INT);

            if ($tamanoDeclarado === false || $tamanoDeclarado < 0 || $tamanoDeclarado !== $tamanoReal) {
                throw RadicacionRecepcionException::conEstado(
                    'El tamaño de un archivo adjunto no coincide.',
                    422,
                    ["{$campo}.tamano" => ['El tamaño del archivo no coincide con el archivo recibido.']]
                );
            }

            if ($tamanoReal > $maxBytes) {
                $limiteMb = (int) round($maxBytes / (1024 * 1024));
                throw RadicacionRecepcionException::conEstado(
                    'Uno de los archivos adjuntos supera el tamaño permitido.',
                    422,
                    ["{$campo}.tamano" => ["El archivo supera el límite de {$limiteMb} MB."]]
                );
            }

            $hash = strtolower(trim((string) ($metadatos['sha256'] ?? '')));
            if (! preg_match('/^[a-f0-9]{64}$/', $hash)) {
                throw RadicacionRecepcionException::conEstado(
                    'La huella de un archivo adjunto no es válida.',
                    422,
                    ["{$campo}.sha256" => ['La huella SHA-256 no es válida.']]
                );
            }

            $hashReal = hash_file('sha256', $origen);
            if (! is_string($hashReal) || ! hash_equals($hashReal, $hash)) {
                throw RadicacionRecepcionException::conEstado(
                    'La huella de un archivo adjunto no coincide.',
                    422,
                    ["{$campo}.sha256" => ['La huella SHA-256 no coincide con el archivo recibido.']]
                );
            }

            $mime = $this->detectarMime($origen);
            if (in_array($mime, $mimesPeligrosos, true)) {
                throw RadicacionRecepcionException::conEstado(
                    'Uno de los archivos adjuntos no es un tipo permitido.',
                    422,
                    ["{$campo}.tipo" => ['El contenido del archivo no está permitido.']]
                );
            }

            $tipoDeclarado = strtolower(trim((string) ($metadatos['tipo'] ?? '')));
            if (! $this->tipoCompatible($tipoDeclarado, $mime)) {
                throw RadicacionRecepcionException::conEstado(
                    'El tipo de un archivo adjunto no coincide con su contenido.',
                    422,
                    ["{$campo}.tipo" => ['El tipo del archivo no coincide con su contenido.']]
                );
            }

            $validados[] = [
                'nombre' => $nombre,
                'origen' => $origen,
                'tamano' => $tamanoReal,
                'mime' => $mime,
                'hash' => $hashReal,
                'extension' => $extension,
            ];
        }

        return $validados;
    }

    private function nombreSeguro(string $nombre): bool
    {
        if ($nombre === '' || mb_strlen($nombre) > 255) {
            return false;
        }

        if (trim($nombre) !== $nombre || str_starts_with($nombre, '.')) {
            return false;
        }

        if (str_contains($nombre, '..') || preg_match('/[\\\\\/\x00-\x1F]/', $nombre)) {
            return false;
        }

        return basename($nombre) === $nombre;
    }

    private function detectarMime(string $ruta): string
    {
        if (! class_exists(\finfo::class)) {
            return 'application/octet-stream';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($ruta);

        return is_string($mime) && $mime !== '' ? strtolower($mime) : 'application/octet-stream';
    }

    private function tipoCompatible(string $declarado, string $real): bool
    {
        if ($declarado === '' || $declarado === 'application/octet-stream') {
            return true;
        }

        if (str_starts_with($declarado, 'image/')) {
            return str_starts_with($real, 'image/');
        }

        if ($declarado === 'application/pdf') {
            return $real === 'application/pdf';
        }

        return true;
    }

    private function rutaDestino(Radicacion $radicacion, string $nombreAlmacenado): string
    {
        $base = trim((string) config('radicacion.archivos.destino_path', 'radicaciones'), '/');

        return $base.'/'.$radicacion->id.'/'.$nombreAlmacenado;
    }

    private function mover(string $origen, string $destino): void
    {
        if (@rename($origen, $destino)) {
            return;
        }

        if (! @copy($origen, $destino)) {
            throw new \RuntimeException('No se pudo mover el archivo adjunto.');
        }

        @unlink($origen);
    }

    /**
     * @param array<int,array{destino:string,origen:string}> $movidos
     */
    private function restaurar(array $movidos): void
    {
        foreach (array_reverse($movidos) as $archivo) {
            if (! is_file($archivo['destino'])) {
                continue;
            }

            if (! @rename($archivo['destino'], $archivo['origen'])) {
                @unlink($archivo['destino']);
            }
        }
    }
}
