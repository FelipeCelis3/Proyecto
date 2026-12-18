<?php

namespace App\Services;

use App\Models\Radicacion;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Clave para ver los documentos del proceso desde el enlace público.
 * La clave se guarda cifrada; solo se muestra una vez al generarla.
 */
class ClaveDocumentosService
{
    public function __construct(protected ActividadService $actividadService)
    {
    }

    public function tieneClave(Radicacion $radicacion): bool
    {
        return $radicacion->clave_documentos_hash !== null;
    }

    public function generar(Radicacion $radicacion, User $actor, Request $request): string
    {
        $clave = Str::random(8);

        DB::transaction(function () use ($radicacion, $clave, $actor, $request) {
            $radicacion->clave_documentos_hash = Hash::make($clave);
            $radicacion->clave_documentos_cifrada = Crypt::encryptString($clave);
            $radicacion->clave_documentos_generada_en = now();
            $radicacion->save();

            $this->actividadService->registrar(
                $actor->id,
                'radicacion.clave_documentos_generada',
                $radicacion->usuario_id,
                ['radicacion_id' => $radicacion->id, 'numero' => $radicacion->numero],
                $request
            );
        }, 3);

        return $clave;
    }

    public function quitar(Radicacion $radicacion, User $actor, Request $request): void
    {
        DB::transaction(function () use ($radicacion, $actor, $request) {
            $radicacion->clave_documentos_hash = null;
            $radicacion->clave_documentos_cifrada = null;
            $radicacion->clave_documentos_generada_en = null;
            $radicacion->save();

            $this->actividadService->registrar(
                $actor->id,
                'radicacion.clave_documentos_quitada',
                $radicacion->usuario_id,
                ['radicacion_id' => $radicacion->id, 'numero' => $radicacion->numero],
                $request
            );
        }, 3);
    }

    /** Clave vigente para mostrarla en Gestión; null si no hay o si se generó antes de guardarla cifrada. */
    public function claveActual(Radicacion $radicacion): ?string
    {
        if ($radicacion->clave_documentos_cifrada === null) {
            return null;
        }

        try {
            return Crypt::decryptString($radicacion->clave_documentos_cifrada);
        } catch (DecryptException) {
            return null;
        }
    }

    public function verificar(Radicacion $radicacion, string $clave): bool
    {
        if (! $this->tieneClave($radicacion)) {
            return true;
        }

        return Hash::check(trim($clave), (string) $radicacion->clave_documentos_hash);
    }

    /** Dueños de la firma (sesión iniciada) no necesitan la clave. */
    public function accesoPermitido(Request $request, Radicacion $radicacion): bool
    {
        if (! $this->tieneClave($radicacion)) {
            return true;
        }

        $usuario = $request->user();
        if ($usuario && $usuario->firma_id !== null && (int) $usuario->firma_id === (int) $radicacion->firma_id) {
            return true;
        }

        return $request->session()->get($this->claveSesion($radicacion)) === $this->huella($radicacion);
    }

    public function desbloquear(Request $request, Radicacion $radicacion): void
    {
        $request->session()->put($this->claveSesion($radicacion), $this->huella($radicacion));
    }

    private function claveSesion(Radicacion $radicacion): string
    {
        return 'docs_desbloqueados_'.$radicacion->id;
    }

    /** Si cambia la clave, las sesiones que la tenían desbloqueada dejan de servir. */
    private function huella(Radicacion $radicacion): string
    {
        return hash('sha256', (string) $radicacion->clave_documentos_hash);
    }
}
