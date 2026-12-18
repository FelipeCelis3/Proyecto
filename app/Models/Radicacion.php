<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Radicacion extends Model
{
    use HasFactory, SoftDeletes;

    public const ESTADO_EN_PROCESO = 'en_proceso';
    public const ESTADO_FINALIZADO = 'finalizado';

    public const TIPO_INSOLVENCIA_PERSONA_NATURAL = 'insolvencia_persona_natural';
    public const TIPO_INSOLVENCIA_PERSONA_NO_NATURAL = 'insolvencia_persona_no_natural';
    public const TIPO_CONCILIACION_EXTRAJUDICIAL = 'conciliacion_extrajudicial';

    protected $table = 'radicaciones';

    protected $hidden = [
        'clave_documentos_hash',
        'clave_documentos_cifrada',
    ];

    protected $fillable = [
        'numero',
        'usuario_id',
        'operador_id',
        'asesor_id',
        'clave_documentos_hash',
        'clave_documentos_cifrada',
        'clave_documentos_generada_en',
        'firma_id',
        'abogado_nombre',
        'abogado_cedula',
        'abogado_tarjeta_profesional',
        'estado',
        'tipo_proceso',
        'area',
        'titular_nombre',
        'titular_cedula',
        'titular_correo',
        'titular_celular',
        'valor_total',
        'total_pagado',
        'datos_formulario',
        'identificador_envio',
        'revisar_misma_cedula_otra_firma',
        'revisada_en',
        'revisada_por_id',
        'revisada_nota',
        'eliminada_por_id',
        'motivo_eliminacion',
    ];

    protected function casts(): array
    {
        return [
            'valor_total' => 'decimal:2',
            'total_pagado' => 'decimal:2',
            'saldo' => 'decimal:2',
            'datos_formulario' => 'array',
            'revisada_en' => 'datetime',
            'deleted_at' => 'datetime',
            'clave_documentos_generada_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operador_id');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_id');
    }

    public function revisadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisada_por_id');
    }

    public function eliminadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eliminada_por_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'radicacion_id');
    }

    public function cambios(): HasMany
    {
        return $this->hasMany(RadicacionCambio::class, 'radicacion_id');
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(RadicacionArchivo::class, 'radicacion_id')->orderBy('id');
    }

    public function firma(): BelongsTo
    {
        return $this->belongsTo(Firma::class, 'firma_id');
    }

    public function etapas(): HasMany
    {
        return $this->hasMany(RadicacionEtapa::class, 'radicacion_id')->orderBy('numero');
    }

    public function etapaActual(): ?RadicacionEtapa
    {
        $etapas = $this->relationLoaded('etapas') ? $this->etapas : $this->etapas()->get();

        return $etapas->firstWhere('completada_en', null);
    }

    public function etapaDocumentos(): HasManyThrough
    {
        return $this->hasManyThrough(
            EtapaDocumento::class,
            RadicacionEtapa::class,
            'radicacion_id',
            'radicacion_etapa_id',
            'id',
            'id'
        );
    }

    public function totalPagado(): float
    {
        $pagado = $this->attributes['total_pagado'] ?? null;
        if ($pagado === null) {
            $pagado = $this->pagos()->sum('monto');
        }

        return round(max(0, (float) $pagado), 2);
    }

    public function saldo(): ?float
    {
        if ($this->valor_total === null) {
            return null;
        }

        if (! array_key_exists('saldo', $this->attributes)) {
            return round(max(0, (float) $this->valor_total - $this->totalPagado()), 2);
        }

        return round(max(0, (float) ($this->attributes['saldo'] ?? 0)), 2);
    }

    public function porcentajePago(): ?float
    {
        if ($this->valor_total === null) {
            return null;
        }

        $valor = (float) $this->valor_total;
        if ($valor <= 0) {
            return $this->totalPagado() > 0 ? 100.0 : 0.0;
        }

        $porcentaje = ($this->totalPagado() / $valor) * 100;

        return round(min(100, max(0, $porcentaje)), 2);
    }

    public function estadoPago(): string
    {
        if ($this->valor_total === null) {
            return 'Por definir';
        }

        return $this->saldo() <= 0 ? 'Pagado' : 'Pendiente';
    }

    public function estaEnProceso(): bool
    {
        return ! $this->estaFinalizada();
    }

    public function estaFinalizada(): bool
    {
        $etapas = $this->relationLoaded('etapas') ? $this->etapas : $this->etapas()->get();

        if ($etapas->isNotEmpty()) {
            return $etapas->every(fn (RadicacionEtapa $etapa) => $etapa->completada_en !== null);
        }

        // Compatibilidad con datos anteriores a la línea del tiempo.
        return $this->estado === self::ESTADO_FINALIZADO;
    }

    public function etiquetaTipoProceso(): string
    {
        $tipos = config('radicacion.tipos_proceso', []);

        return $tipos[$this->tipo_proceso] ?? 'Sin definir';
    }

    public function etiquetaArea(): ?string
    {
        if ($this->tipo_proceso !== self::TIPO_CONCILIACION_EXTRAJUDICIAL || ! $this->area) {
            return null;
        }
        $areas = config('radicacion.areas', []);

        return $areas[$this->area] ?? null;
    }

    public function etiquetaEstadoProceso(): string
    {
        $etapa = $this->etapaActual();

        if ($etapa !== null) {
            return $etapa->nombre;
        }

        $etapas = $this->relationLoaded('etapas') ? $this->etapas : $this->etapas()->get();

        if ($etapas->isNotEmpty()) {
            return 'Finalizado';
        }

        return match ($this->estado) {
            self::ESTADO_EN_PROCESO => 'En proceso',
            self::ESTADO_FINALIZADO => 'Finalizado',
            default => ucfirst(str_replace('_', ' ', (string) $this->estado)),
        };
    }

    public function etiquetaEstadoPago(): string
    {
        return $this->estadoPago();
    }

    public function pagoAprobado(): bool
    {
        return $this->valor_total !== null && $this->saldo() !== null && $this->saldo() <= 0;
    }
}
