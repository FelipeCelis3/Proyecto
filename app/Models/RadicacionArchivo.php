<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadicacionArchivo extends Model
{
    protected $table = 'radicacion_archivos';

    protected $fillable = [
        'radicacion_id',
        'nombre_original',
        'nombre_almacenado',
        'ruta',
        'tamano',
        'mime',
        'hash_sha256',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
        ];
    }

    public function radicacion(): BelongsTo
    {
        return $this->belongsTo(Radicacion::class, 'radicacion_id');
    }

    public function tamanoLegible(): string
    {
        $bytes = max(0, (int) $this->tamano);
        $unidades = ['B', 'KB', 'MB', 'GB'];
        $indice = 0;
        $valor = (float) $bytes;

        while ($valor >= 1024 && $indice < count($unidades) - 1) {
            $valor /= 1024;
            $indice++;
        }

        $decimales = $indice === 0 ? 0 : 1;

        return number_format($valor, $decimales, ',', '.').' '.$unidades[$indice];
    }
}
