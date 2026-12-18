<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RadicacionEtapa extends Model
{
    use HasFactory;

    protected $table = 'radicacion_etapas';

    protected $fillable = [
        'radicacion_id',
        'numero',
        'clave',
        'nombre',
        'completada_en',
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'completada_en' => 'datetime',
        ];
    }

    public function radicacion(): BelongsTo
    {
        return $this->belongsTo(Radicacion::class, 'radicacion_id');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(EtapaDocumento::class, 'radicacion_etapa_id')->orderByDesc('version');
    }

    public function ultimoDocumento(): ?EtapaDocumento
    {
        return $this->documentos()->first();
    }
}
