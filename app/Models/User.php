<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Modulo;
use App\Models\Permiso;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'cedula',
        'correo',
        'correo_acceso',
        'firma_id',
        'password',
        'rol_id',
        'activo',
        'orden',
        'debe_cambiar_password',
        'ultimo_acceso',
        'eliminado_por_id',
        'motivo_eliminacion',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected ?array $cachePermisos = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'orden' => 'integer',
            'debe_cambiar_password' => 'boolean',
            'ultimo_acceso' => 'datetime',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'rol_id');
    }

    public function eliminadoPor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'eliminado_por_id');
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_usuario', 'usuario_id', 'permiso_id')->withTimestamps();
    }

    public function actividadesRealizadas(): HasMany
    {
        return $this->hasMany(RegistroActividad::class, 'usuario_que_actua_id');
    }

    public function actividadesRecibidas(): HasMany
    {
        return $this->hasMany(RegistroActividad::class, 'usuario_afectado_id');
    }

    public function radicaciones(): HasMany
    {
        return $this->hasMany(Radicacion::class, 'usuario_id');
    }

    public function radicacionesAsignadas(): HasMany
    {
        return $this->hasMany(Radicacion::class, 'operador_id');
    }

    public function radicacionesAsesoradas(): HasMany
    {
        return $this->hasMany(Radicacion::class, 'asesor_id');
    }

    public function firmas(): HasMany
    {
        return $this->hasMany(Firma::class, 'operador_id');
    }

    /**
     * Firma cuya cuenta de acceso es este usuario (rol cliente).
     */
    public function firma(): BelongsTo
    {
        return $this->belongsTo(Firma::class, 'firma_id');
    }

    public function sesionesAcceso(): HasMany
    {
        return $this->hasMany(SesionAcceso::class, 'usuario_id')->orderByDesc('ingreso_en');
    }

    public function tieneRol(string $slug): bool
    {
        $rol = $this->relationLoaded('rol') ? $this->rol : $this->rol()->first();

        return $rol && $rol->slug === $slug;
    }

    public function esProgramador(): bool
    {
        return $this->tieneRol('programador');
    }

    public function esOperador(): bool
    {
        return $this->tieneRol('operador');
    }

    public function tienePermiso(string $modulo, string $accion): bool
    {
        if ($this->esProgramador()) {
            return true;
        }

        if ($this->cachePermisos === null) {
            $this->cargarCachePermisos();
        }

        return isset($this->cachePermisos[$modulo.'.'.$accion]);
    }

    public function cargarCachePermisos(): void
    {
        $this->cachePermisos = $this->permisos()
            ->with('modulo:id,slug')
            ->get()
            ->filter(fn (Permiso $permiso) => $permiso->modulo !== null)
            ->mapWithKeys(fn (Permiso $permiso) => [$permiso->modulo->slug.'.'.$permiso->accion => true])
            ->all();
    }

    public function limpiarCachePermisos(): void
    {
        $this->cachePermisos = null;
    }

    public function modulosVisibles(): \Illuminate\Support\Collection
    {
        $modulos = Modulo::query()->where('activo', true)->orderBy('nombre')->get();

        return $modulos->filter(fn (Modulo $modulo) => $this->tienePermiso($modulo->slug, 'ver'))->values();
    }

    public function registrarUltimoAcceso(): void
    {
        $this->forceFill(['ultimo_acceso' => now()])->save();
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function routeNotificationForMail($notification = null): string
    {
        return $this->correo;
    }

}
