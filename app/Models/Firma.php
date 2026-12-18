<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Firma extends Model
{
    use HasFactory;

    public const NOMBRE_MAX = 80;

    protected $table = 'firmas';

    protected $fillable = [
        'nombre',
        'nombre_normalizado',
        'operador_id',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operador_id');
    }

    public function cuentaCliente(): HasOne
    {
        return $this->hasOne(User::class, 'firma_id');
    }

    public function esFija(): bool
    {
        return $this->operador_id !== null;
    }

    public function esRotativa(): bool
    {
        return $this->operador_id === null;
    }

    public function radicaciones(): HasMany
    {
        return $this->hasMany(Radicacion::class, 'firma_id');
    }

    public function scopeActivas($query)
    {
        return $query->where('activa', true);
    }
}
