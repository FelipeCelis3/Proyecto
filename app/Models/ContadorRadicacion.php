<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContadorRadicacion extends Model
{
    protected $table = 'contadores_radicaciones';

    protected $fillable = [
        'anio',
        'ultimo_consecutivo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'ultimo_consecutivo' => 'integer',
        ];
    }
}
