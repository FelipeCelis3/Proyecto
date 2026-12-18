<?php

namespace App\Services;

use App\Models\Firma;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use RuntimeException;

class FirmaService
{
    public function __construct(protected AsignacionOperadorService $asignacionOperador)
    {
    }

    public function normalizar(string $nombre): string
    {
        return self::normalizarStatic($nombre);
    }

    public static function normalizarStatic(string $nombre): string
    {
        $texto = trim((string) preg_replace('/\s+/u', ' ', $nombre));

        if ((bool) config('radicacion.normalizacion_firma', true)) {
            $texto = Str::ascii($texto);
            $texto = Str::lower($texto);
        }

        return trim($texto);
    }

    /**
     * Resuelve la firma por nombre y decide la operadora de esta radicación.
     * Debe llamarse dentro de una transacción.
     *
     * - Firma fija: siempre su operadora; si está inactiva lanza excepción.
     * - Firma rotativa: avanza la rotación global y sigue rotativa.
     * - Firma nueva: avanza la rotación y, según configuración, queda fija
     *   a la operadora asignada o rotativa.
     *
     * @return array{firma:Firma,operador:User,creada:bool}
     */
    public function resolverOCrear(string $nombre): array
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', $nombre));

        if (! $this->nombreValido($nombre)) {
            throw new RuntimeException('FIRMA_NOMBRE_INVALIDO');
        }

        $normalizado = $this->normalizar($nombre);

        $firma = Firma::query()
            ->where('nombre_normalizado', $normalizado)
            ->lockForUpdate()
            ->first();

        if ($firma) {
            return $this->resolverExistente($firma);
        }

        $operador = $this->asignacionOperador->asignarGlobal();
        $fijar = (bool) config('radicacion.fijar_firma_nueva_al_primer_uso', true);

        try {
            $firma = Firma::query()->create([
                'nombre' => $nombre,
                'nombre_normalizado' => $normalizado,
                'operador_id' => $fijar ? $operador->id : null,
                'activa' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Otra petición creó la firma al mismo tiempo. Se respeta la
            // configuración que quedó guardada; si es rotativa usamos la
            // operadora que ya había tomado esta petición.
            $firma = Firma::query()
                ->where('nombre_normalizado', $normalizado)
                ->lockForUpdate()
                ->first();

            if (! $firma) {
                throw new RuntimeException('FIRMA_NO_DISPONIBLE');
            }

            return $this->resolverExistente($firma, $operador);
        }

        return ['firma' => $firma, 'operador' => $operador, 'creada' => true];
    }

    /**
     * Crea una firma desde la ventana de administración. Sin operadora queda
     * rotativa; no consume la rotación hasta que llegue una radicación.
     */
    public function crear(string $nombre, ?int $operadorId = null): Firma
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', $nombre));

        if (! $this->nombreValido($nombre)) {
            throw new RuntimeException('FIRMA_NOMBRE_INVALIDO');
        }

        $operador = $operadorId === null ? null : $this->operadoraActiva($operadorId);

        return Firma::query()->create([
            'nombre' => $nombre,
            'nombre_normalizado' => $this->normalizar($nombre),
            'operador_id' => $operador?->id,
            'activa' => true,
        ]);
    }

    /**
     * Actualiza nombre y operadora. Si operadorId es null la firma pasa a
     * rotativa. Los cambios solo aplican a radicaciones futuras.
     */
    public function actualizar(Firma $firma, string $nombre, ?int $operadorId = null): void
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', $nombre));

        if (! $this->nombreValido($nombre)) {
            throw new RuntimeException('FIRMA_NOMBRE_INVALIDO');
        }

        $operador = $operadorId === null ? null : $this->operadoraActiva($operadorId);

        $firma->nombre = $nombre;
        $firma->nombre_normalizado = $this->normalizar($nombre);
        $firma->operador_id = $operador?->id;
        $firma->save();
    }

    public function renombrar(Firma $firma, string $nombre): void
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', $nombre));

        if (! $this->nombreValido($nombre)) {
            throw new RuntimeException('FIRMA_NOMBRE_INVALIDO');
        }

        $firma->nombre = $nombre;
        $firma->nombre_normalizado = $this->normalizar($nombre);
        $firma->save();
    }

    /**
     * @return array{firma:Firma,operador:User,creada:bool}
     */
    protected function resolverExistente(Firma $firma, ?User $operadorAsignado = null): array
    {
        if (! $firma->activa) {
            throw new RuntimeException('FIRMA_INACTIVA');
        }

        if ($firma->operador_id === null) {
            $operador = $operadorAsignado ?? $this->asignacionOperador->asignarGlobal();

            return ['firma' => $firma, 'operador' => $operador, 'creada' => false];
        }

        $operador = $firma->operador()->first();

        if (! $operador || ! $operador->activo) {
            throw new RuntimeException('FIRMA_SIN_OPERADORA_ACTIVA');
        }

        return ['firma' => $firma, 'operador' => $operador, 'creada' => false];
    }

    protected function operadoraActiva(int $operadorId): User
    {
        $operador = User::query()
            ->whereKey($operadorId)
            ->where('activo', true)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
            ->first();

        if (! $operador) {
            throw new RuntimeException('FIRMA_SIN_OPERADORA_ACTIVA');
        }

        return $operador;
    }

    protected function nombreValido(string $nombre): bool
    {
        return $nombre !== '' && mb_strlen($nombre) <= Firma::NOMBRE_MAX;
    }
}
