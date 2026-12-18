<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    use HasFactory;

    public const TIPO_PAGO = 'pago';
    public const TIPO_AJUSTE = 'ajuste';

    protected $table = 'pagos';

    protected $fillable = [
        'radicacion_id',
        'monto',
        'tipo',
        'fecha',
        'nota',
        'registrado_por',
        'token_envio',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    protected static function booted(): void
    {
        $sincronizarTotal = function (Pago $pago): void {
            if (! $pago->radicacion_id) {
                return;
            }

            $total = (float) static::query()
                ->where('radicacion_id', $pago->radicacion_id)
                ->sum('monto');

            Radicacion::query()
                ->where('id', $pago->radicacion_id)
                ->update(['total_pagado' => $total]);
        };

        static::saved($sincronizarTotal);
        static::deleted($sincronizarTotal);
    }

    public function radicacion(): BelongsTo
    {
        return $this->belongsTo(Radicacion::class, 'radicacion_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
