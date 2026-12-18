<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContadorAsignacion extends Model
{
    protected $table = 'contadores_asignacion';

    protected $fillable = [
        'grupo',
        'ultimo_operador_id',
        'ultimo_orden_asignado',
    ];

    public function ultimoOperador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ultimo_operador_id');
    }
}
