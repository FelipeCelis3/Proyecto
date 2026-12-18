<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SesionAcceso extends Model
{
    use HasFactory;

    public const MOTIVO_CIERRE_MANUAL = 'cierre_manual';
    public const MOTIVO_SESION_EXPIRADA = 'sesion_expirada';
    public const MOTIVO_REEMPLAZADA = 'reemplazada';

    protected $table = 'sesiones_acceso';

    protected $fillable = [
        'usuario_id',
        'session_id',
        'ingreso_en',
        'ultima_actividad',
        'salida_en',
        'motivo_salida',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'ingreso_en' => 'datetime',
            'ultima_actividad' => 'datetime',
            'salida_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function scopeActivas($query)
    {
        return $query->whereNull('salida_en');
    }

    public function estaVencida(?Carbon $referencia = null): bool
    {
        if ($this->salida_en !== null) {
            return false;
        }

        $referencia ??= now();
        $minutos = max(1, (int) config('sesiones.minutos_inactividad', 30));

        return $this->ultima_actividad->lt($referencia->copy()->subMinutes($minutos));
    }

    public function duracion(): string
    {
        if ($this->salida_en === null) {
            return 'En curso';
        }

        $minutos = max(0, $this->ingreso_en->diffInMinutes($this->salida_en));

        if ($minutos < 60) {
            return $minutos.' min';
        }

        return intdiv($minutos, 60).' h '.($minutos % 60).' min';
    }

    public function etiquetaMotivoSalida(): string
    {
        return match ($this->motivo_salida) {
            self::MOTIVO_CIERRE_MANUAL => 'Cierre manual',
            self::MOTIVO_SESION_EXPIRADA => 'Sesión expirada',
            self::MOTIVO_REEMPLAZADA => 'Reemplazada',
            default => $this->salida_en === null ? 'En curso' : '—',
        };
    }
}
