<?php

namespace App\Services;

use App\Models\Firma;
use App\Models\Pago;
use App\Models\Radicacion;
use App\Models\RadicacionCambio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RadicacionGestionService
{
    public function __construct(
        protected ActividadService $actividadService,
    ) {
    }

    /**
     * Registra un pago o un ajuste. Los movimientos son inmutables y el pago
     * total no finaliza ni bloquea la radicación: el proceso avanza por etapas
     * y el pago se controla por separado.
     *
     * @param array<string,mixed> $datos
     */
    public function registrarMovimiento(Radicacion $radicacion, array $datos, User $actor): Pago
    {
        $tokenEnvio = (string) ($datos['token_envio'] ?? '');

        return DB::transaction(function () use ($radicacion, $datos, $actor, $tokenEnvio) {
            User::query()->whereKey($radicacion->usuario_id)->lockForUpdate()->first();
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();

            if ($tokenEnvio !== '' && Pago::query()->where('token_envio', $tokenEnvio)->exists()) {
                // Doble clic o reenvío del mismo formulario: se reutiliza el registro original.
                return Pago::query()->where('token_envio', $tokenEnvio)->firstOrFail();
            }

            $tipo = (string) ($datos['tipo'] ?? '');
            $monto = round((float) ($datos['monto'] ?? 0), 2);
            $nota = trim((string) ($datos['nota'] ?? ''));

            if ($rad->valor_total === null) {
                throw ValidationException::withMessages([
                    'monto' => ['Debe definir el valor total antes de registrar pagos o ajustes.'],
                ]);
            }

            $valorTotal = (float) $rad->valor_total;
            $pagado = $rad->totalPagado();

            if ($tipo === Pago::TIPO_PAGO) {
                if ($monto <= 0) {
                    throw ValidationException::withMessages(['monto' => ['El monto del pago debe ser mayor que cero.']]);
                }
                if ($monto > round($valorTotal - $pagado, 2)) {
                    throw ValidationException::withMessages(['monto' => ['El monto supera el saldo pendiente de la radicación.']]);
                }
            } elseif ($tipo === Pago::TIPO_AJUSTE) {
                if ($monto == 0) {
                    throw ValidationException::withMessages(['monto' => ['El ajuste no puede ser cero.']]);
                }
                if ($nota === '') {
                    throw ValidationException::withMessages(['nota' => ['La nota es obligatoria para registrar un ajuste.']]);
                }
                $resultado = round($pagado + $monto, 2);
                if ($resultado < 0 || $resultado > $valorTotal) {
                    throw ValidationException::withMessages([
                        'monto' => ['El ajuste dejaría el total pagado por debajo de cero o por encima del valor total.'],
                    ]);
                }
            } else {
                throw ValidationException::withMessages(['tipo' => ['El tipo de movimiento no es válido.']]);
            }

            $pago = Pago::query()->create([
                'radicacion_id' => $rad->id,
                'monto' => $monto,
                'tipo' => $tipo,
                'fecha' => $datos['fecha'],
                'nota' => $nota !== '' ? $nota : null,
                'registrado_por' => $actor->id,
                'token_envio' => $tokenEnvio !== '' ? $tokenEnvio : null,
            ]);

            $this->actividadService->registrar(
                $actor->id,
                'radicacion.movimiento_registrado',
                $rad->usuario_id,
                [
                    'radicacion_id' => $rad->id,
                    'numero' => $rad->numero,
                    'tipo' => $tipo,
                    'monto' => number_format($monto, 2, '.', ''),
                ]
            );

            return $pago;
        }, 3);
    }

    /**
     * Edita valor total, tipo de proceso y asesor. El pago es independiente de
     * la etapa del proceso, así que la edición no se bloquea por saldo.
     *
     * @param array<string,mixed> $datos
     */
    public function editar(Radicacion $radicacion, array $datos, User $actor): Radicacion
    {
        return DB::transaction(function () use ($radicacion, $datos, $actor) {
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();

            $cambios = [];

            if (array_key_exists('valor_total', $datos) && $datos['valor_total'] !== null && $datos['valor_total'] !== '') {
                $nuevo = round((float) $datos['valor_total'], 2);
                if ($nuevo <= 0) {
                    throw ValidationException::withMessages(['valor_total' => ['El valor total debe ser mayor que cero.']]);
                }
                if ($nuevo < $rad->totalPagado()) {
                    throw ValidationException::withMessages([
                        'valor_total' => ['El valor total no puede ser menor que lo ya pagado.'],
                    ]);
                }
                if ((float) $rad->valor_total !== $nuevo) {
                    $cambios[] = ['campo' => 'valor_total', 'anterior' => $rad->valor_total, 'nuevo' => $nuevo];
                    $rad->valor_total = $nuevo;
                }
            }

            if (array_key_exists('tipo_proceso', $datos) && $datos['tipo_proceso'] !== null && $datos['tipo_proceso'] !== '') {
                $nuevo = (string) $datos['tipo_proceso'];
                $permitidos = array_keys((array) config('radicacion.tipos_proceso', []));
                if (! in_array($nuevo, $permitidos, true)) {
                    throw ValidationException::withMessages(['tipo_proceso' => ['El tipo de proceso no es válido.']]);
                }
                if ($rad->tipo_proceso !== $nuevo) {
                    $cambios[] = ['campo' => 'tipo_proceso', 'anterior' => $rad->tipo_proceso, 'nuevo' => $nuevo];
                    $rad->tipo_proceso = $nuevo;
                }
            }

            $tipoFinal = $rad->tipo_proceso;
            $tocaArea = array_key_exists('area', $datos)
                || (array_key_exists('tipo_proceso', $datos) && $datos['tipo_proceso'] !== null && $datos['tipo_proceso'] !== '');
            $areaFinal = null;

            if ($tocaArea) {
                $areaEntrada = array_key_exists('area', $datos) ? $datos['area'] : $rad->area;

                if ($tipoFinal === Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL) {
                    $areaFinal = is_string($areaEntrada) && trim($areaEntrada) !== '' ? trim($areaEntrada) : null;
                    $permitidas = array_keys((array) config('radicacion.areas', []));
                    if ($areaFinal === null) {
                        throw ValidationException::withMessages(['area' => ['El área es obligatoria para conciliación extrajudicial.']]);
                    }
                    if (! in_array($areaFinal, $permitidas, true)) {
                        throw ValidationException::withMessages(['area' => ['El área no es válida.']]);
                    }
                }

                if (($rad->area ?? null) !== $areaFinal) {
                    $cambios[] = ['campo' => 'area', 'anterior' => $rad->area, 'nuevo' => $areaFinal];
                    $rad->area = $areaFinal;
                }
            }

            if (array_key_exists('asesor_id', $datos)) {
                $nuevo = $datos['asesor_id'] === '' ? null : (int) $datos['asesor_id'];
                if ($nuevo !== null && ! User::query()
                    ->whereKey($nuevo)
                    ->where('activo', true)
                    ->whereHas('rol', fn ($q) => $q->whereIn('slug', ['administrador', 'programador']))
                    ->exists()) {
                    throw ValidationException::withMessages(['asesor_id' => ['El asesor debe ser un administrador o programador activo.']]);
                }
                if ((int) ($rad->asesor_id ?? 0) !== (int) ($nuevo ?? 0)) {
                    $cambios[] = ['campo' => 'asesor_id', 'anterior' => $rad->asesor_id, 'nuevo' => $nuevo];
                    $rad->asesor_id = $nuevo;
                }
            }

            foreach ($cambios as $cambio) {
                RadicacionCambio::query()->create([
                    'radicacion_id' => $rad->id,
                    'campo' => $cambio['campo'],
                    'valor_anterior' => $this->valorComoTexto($cambio['anterior']),
                    'valor_nuevo' => $this->valorComoTexto($cambio['nuevo']),
                    'registrado_por' => $actor->id,
                ]);

                $this->actividadService->registrar(
                    $actor->id,
                    'radicacion.cambio',
                    $rad->usuario_id,
                    [
                        'radicacion_id' => $rad->id,
                        'numero' => $rad->numero,
                        'campo' => $cambio['campo'],
                        'valor_anterior' => $this->valorComoTexto($cambio['anterior']),
                        'valor_nuevo' => $this->valorComoTexto($cambio['nuevo']),
                    ]
                );
            }

            $rad->save();
            $rad->refresh();

            return $rad;
        }, 3);
    }

    /**
     * @param array{operador_id:int,asesor_id:?int,nota:string} $datos
     */
    public function asignarOperadorAsesor(Radicacion $radicacion, array $datos, User $actor): Radicacion
    {
        $nota = trim((string) ($datos['nota'] ?? ''));
        $yaAsignada = $radicacion->operador_id !== null;
        if ($yaAsignada && $nota === '') {
            throw ValidationException::withMessages(['nota' => ['La nota es obligatoria al reasignar.']]);
        }

        return DB::transaction(function () use ($radicacion, $datos, $actor, $nota, $yaAsignada) {
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();

            $operadorId = (int) $datos['operador_id'];
            $operador = User::query()
                ->whereKey($operadorId)
                ->where('activo', true)
                ->whereHas('rol', fn ($q) => $q->where('slug', 'operador'))
                ->first();
            if (! $operador) {
                throw ValidationException::withMessages(['operador_id' => ['La operadora debe estar activa.']]);
            }

            $asesorId = array_key_exists('asesor_id', $datos) && $datos['asesor_id'] !== null && $datos['asesor_id'] !== ''
                ? (int) $datos['asesor_id']
                : null;
            if ($asesorId !== null) {
                $okAsesor = User::query()
                    ->whereKey($asesorId)
                    ->where('activo', true)
                    ->whereHas('rol', fn ($q) => $q->whereIn('slug', ['administrador', 'programador']))
                    ->exists();
                if (! $okAsesor) {
                    throw ValidationException::withMessages(['asesor_id' => ['El asesor debe ser un administrador o programador activo.']]);
                }
            }

            $cambios = [];
            if ((int) ($rad->operador_id ?? 0) !== (int) $operador->id) {
                $cambios[] = ['campo' => 'operador_id', 'anterior' => $rad->operador_id, 'nuevo' => $operador->id];
                $rad->operador_id = $operador->id;
            }
            if ((int) ($rad->asesor_id ?? 0) !== (int) ($asesorId ?? 0)) {
                $cambios[] = ['campo' => 'asesor_id', 'anterior' => $rad->asesor_id, 'nuevo' => $asesorId];
                $rad->asesor_id = $asesorId;
            }

            if ($cambios !== []) {
                foreach ($cambios as $cambio) {
                    RadicacionCambio::query()->create([
                        'radicacion_id' => $rad->id,
                        'campo' => $cambio['campo'],
                        'valor_anterior' => $this->valorComoTexto($cambio['anterior']),
                        'valor_nuevo' => $this->valorComoTexto($cambio['nuevo']),
                        'registrado_por' => $actor->id,
                    ]);
                }

                $this->actividadService->registrar(
                    $actor->id,
                    $yaAsignada ? 'radicacion.reasignada' : 'radicacion.asignada',
                    $rad->usuario_id,
                    [
                        'radicacion_id' => $rad->id,
                        'numero' => $rad->numero,
                        'operador_id' => $rad->operador_id,
                        'asesor_id' => $rad->asesor_id,
                        'nota' => $nota !== '' ? $nota : null,
                    ]
                );
            }

            $rad->save();
            $rad->refresh();

            return $rad;
        }, 3);
    }

    /**
     * Marca una radicación con indicador de revisión como revisada. Solo se
     * permite una vez y queda registrado quién y con qué nota.
     */
    public function marcarRevisada(Radicacion $radicacion, string $nota, User $actor): Radicacion
    {
        return DB::transaction(function () use ($radicacion, $nota, $actor) {
            $rad = Radicacion::query()->whereKey($radicacion->id)->lockForUpdate()->firstOrFail();

            if ($rad->revisar_misma_cedula_otra_firma === null) {
                throw ValidationException::withMessages([
                    'nota' => ['La radicación no tiene un indicador de revisión pendiente.'],
                ]);
            }

            if ($rad->revisada_en !== null) {
                throw ValidationException::withMessages([
                    'nota' => ['La radicación ya fue marcada como revisada.'],
                ]);
            }

            $rad->revisada_en = now();
            $rad->revisada_por_id = $actor->id;
            $rad->revisada_nota = trim($nota);
            $rad->save();

            $this->actividadService->registrar(
                $actor->id,
                'radicacion.revisada',
                $rad->usuario_id,
                [
                    'radicacion_id' => $rad->id,
                    'numero' => $rad->numero,
                    'indicador' => $rad->revisar_misma_cedula_otra_firma,
                    'nota' => $rad->revisada_nota,
                ]
            );

            return $rad;
        }, 3);
    }



    private function valorComoTexto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_numeric($valor)) {
            return number_format((float) $valor, 2, '.', '');
        }

        return (string) $valor;
    }
}
