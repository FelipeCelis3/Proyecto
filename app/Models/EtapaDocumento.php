<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtapaDocumento extends Model
{
    use HasFactory;

    protected $table = 'etapa_documentos';

    protected $fillable = [
        'radicacion_etapa_id',
        'version',
        'ruta',
        'nombre_original',
        'tamano',
        'mime',
        'sha256',
        'subido_por_id',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
            'version' => 'integer',
        ];
    }

    public function etapa(): BelongsTo
    {
        return $this->belongsTo(RadicacionEtapa::class, 'radicacion_etapa_id');
    }

    public function subidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por_id');
    }
}
