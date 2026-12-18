<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadicacionCambio extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'radicacion_cambios';

    protected $fillable = [
        'radicacion_id',
        'campo',
        'valor_anterior',
        'valor_nuevo',
        'motivo',
        'registrado_por',
    ];

    public function radicacion(): BelongsTo
    {
        return $this->belongsTo(Radicacion::class, 'radicacion_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
