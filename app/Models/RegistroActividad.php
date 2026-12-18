<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroActividad extends Model
{
    protected $table = 'registro_actividad';

    public const UPDATED_AT = null;

    protected $fillable = [
        'usuario_que_actua_id',
        'accion',
        'usuario_afectado_id',
        'detalle',
        'ip',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'detalle' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function usuarioQueActua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_que_actua_id');
    }

    public function usuarioAfectado(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_afectado_id');
    }
}
