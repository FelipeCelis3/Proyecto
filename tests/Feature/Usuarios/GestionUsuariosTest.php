<?php

namespace Tests\Feature\Usuarios;

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\RegistroActividad;
use App\Models\Role;
use App\Models\SesionAcceso;
use App\Models\User;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GestionUsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolProgramador;
    protected Role $rolUsuario;
    protected Role $rolOperador;
    protected Role $rolAdministrador;
    protected int $secuenciaCedula = 8000000000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);

        config(['modulos' => [['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true]]]);
        $this->seed(ModuloPermisoSeeder::class);
    }

    protected function siguienteCedula(): string
    {
        return (string) $this->secuenciaCedula++;
    }

    protected function crearProgramador(array $atributos = []): User
    {
        return User::factory()->sinCambioObligatorio()->create(array_merge([
            'rol_id' => $this->rolProgramador->id,
            'cedula' => $this->siguienteCedula(),
            'password' => Hash::make('Temporal123'),
        ], $atributos));
    }

    protected function crearUsuarioBasico(Role $rol, array $atributos = []): User
    {
        return User::factory()->sinCambioObligatorio()->create(array_merge([
            'rol_id' => $rol->id,
            'cedula' => $this->siguienteCedula(),
            'password' => Hash::make('Temporal123'),
        ], $atributos));
    }

    public function test_programador_entra_a_usuarios_y_los_demas_roles_reciben_403(): void
    {
        $programador = $this->crearProgramador();

        $this->actingAs($programador)
            ->get(route('usuarios.index'))
            ->assertOk();

        foreach ([$this->rolUsuario, $this->rolOperador, $this->rolAdministrador] as $rol) {
            $usuario = $this->crearUsuarioBasico($rol);

            $this->actingAs($usuario)
                ->get(route('usuarios.index'))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->get('/usuarios/crear')
                ->assertForbidden();
        }
    }

    public function test_crear_usuario_con_contrasena_temporal_y_permisos_copiados_del_rol(): void
    {
        $programador = $this->crearProgramador();

        // Módulo adicional permitido para no programadores, para verificar copia de permisos de partida.
        $moduloTramites = Modulo::query()->create(['slug' => 'tramites', 'nombre' => 'Trámites', 'activo' => true]);
        $permisoVerTramites = Permiso::query()->create(['modulo_id' => $moduloTramites->id, 'accion' => 'ver']);
        $this->rolOperador->permisos()->sync([$permisoVerTramites->id]);

        $respuesta = $this->actingAs($programador)->post(route('usuarios.store'), [
            'nombre' => 'Nuevo Operador',
            'cedula' => '1020304050',
            'correo' => 'nuevo.operador@centro.prueba',
            'rol_id' => $this->rolOperador->id,
            'orden' => 1,
        ]);

        $nuevo = User::query()->where('correo', 'nuevo.operador@centro.prueba')->firstOrFail();

        $respuesta->assertRedirect(route('usuarios.show', $nuevo));
        $respuesta->assertSessionHas('contrasena_temporal');
        $respuesta->assertSessionHas('estado');

        $this->assertTrue($nuevo->debe_cambiar_password);
        $this->assertTrue($nuevo->activo);
        $this->assertSame('1020304050', $nuevo->cedula);
        $this->assertSame(1, $nuevo->orden);
        $this->assertTrue($nuevo->permisos()->where('permisos.id', $permisoVerTramites->id)->exists());

        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $programador->id,
            'accion' => 'crear_usuario',
            'usuario_afectado_id' => $nuevo->id,
        ]);
    }

    public function test_crear_usuario_requiere_cedula_valida_y_unica(): void
    {
        $programador = $this->crearProgramador(['cedula' => '1099887766']);

        $this->actingAs($programador)->post(route('usuarios.store'), [
            'nombre' => 'Sin Cédula',
            'correo' => 'sin.cedula@centro.prueba',
            'rol_id' => $this->rolUsuario->id,
        ])->assertSessionHasErrors('cedula');

        $this->actingAs($programador)->post(route('usuarios.store'), [
            'nombre' => 'Cédula Duplicada',
            'cedula' => '1099887766',
            'correo' => 'duplicada@centro.prueba',
            'rol_id' => $this->rolUsuario->id,
        ])->assertSessionHasErrors('cedula');

        $this->assertDatabaseMissing('usuarios', ['correo' => 'sin.cedula@centro.prueba']);
        $this->assertDatabaseMissing('usuarios', ['correo' => 'duplicada@centro.prueba']);
    }

    public function test_edicion_de_permisos_por_usuario(): void
    {
        $programador = $this->crearProgramador();
        $operador = $this->crearUsuarioBasico($this->rolOperador);

        $moduloTramites = Modulo::query()->create(['slug' => 'tramites', 'nombre' => 'Trámites', 'activo' => true]);
        $permisoVer = Permiso::query()->create(['modulo_id' => $moduloTramites->id, 'accion' => 'ver']);
        $permisoCrear = Permiso::query()->create(['modulo_id' => $moduloTramites->id, 'accion' => 'crear']);

        $respuesta = $this->actingAs($programador)->put(route('usuarios.permisos', $operador), [
            'permisos' => [$permisoVer->id, $permisoCrear->id],
        ]);

        $respuesta->assertRedirect(route('usuarios.show', $operador));
        $this->assertTrue($operador->fresh()->permisos()->where('permisos.id', $permisoVer->id)->exists());
        $this->assertTrue($operador->fresh()->permisos()->where('permisos.id', $permisoCrear->id)->exists());

        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $programador->id,
            'accion' => 'cambio_permisos',
            'usuario_afectado_id' => $operador->id,
        ]);
    }

    public function test_imposible_asignar_modulo_usuarios_a_no_programador(): void
    {
        $programador = $this->crearProgramador();
        $operador = $this->crearUsuarioBasico($this->rolOperador);

        $permisoUsuariosVer = Permiso::query()->whereHas('modulo', fn ($q) => $q->where('slug', 'usuarios'))
            ->where('accion', 'ver')->firstOrFail();

        $this->actingAs($programador)->put(route('usuarios.permisos', $operador), [
            'permisos' => [$permisoUsuariosVer->id],
        ])->assertRedirect(route('usuarios.show', $operador));

        $this->assertFalse($operador->fresh()->permisos()->where('permisos.id', $permisoUsuariosVer->id)->exists());
    }

    public function test_proteccion_del_ultimo_programador_activo(): void
    {
        $programador = $this->crearProgramador();
        $firma = \App\Models\Firma::query()->create([
            'nombre' => 'Firma Proteccion',
            'nombre_normalizado' => 'firma proteccion',
            'operador_id' => null,
            'activa' => true,
        ]);

        $this->actingAs($programador)->put(route('usuarios.update', $programador), [
            'nombre' => $programador->nombre,
            'cedula' => $programador->cedula,
            'correo' => $programador->correo,
            'rol_id' => $this->rolUsuario->id,
            'firma_id' => $firma->id,
            'activo' => 1,
            'reemplazar_permisos' => 0,
        ])->assertSessionHasErrors('rol_id');

        $this->actingAs($programador)->put(route('usuarios.update', $programador), [
            'nombre' => $programador->nombre,
            'cedula' => $programador->cedula,
            'correo' => $programador->correo,
            'rol_id' => $this->rolProgramador->id,
            'activo' => 0,
            'reemplazar_permisos' => 0,
        ])->assertSessionHasErrors('activo');
    }

    public function test_nadie_puede_editar_sus_propios_permisos(): void
    {
        $this->crearProgramador();
        $otroProgramador = $this->crearProgramador(['correo' => 'prog2@centro.prueba']);

        $moduloTramites = Modulo::query()->create(['slug' => 'tramites', 'nombre' => 'Trámites', 'activo' => true]);
        $permisoVer = Permiso::query()->create(['modulo_id' => $moduloTramites->id, 'accion' => 'ver']);

        // Usamos otro programador como actor sobre sí mismo: no debería poder (aunque sea programador, la regla aplica).
        $this->actingAs($otroProgramador)->put(route('usuarios.permisos', $otroProgramador), [
            'permisos' => [$permisoVer->id],
        ])->assertSessionHasErrors('permisos');
    }

    public function test_menu_muestra_solo_lo_permitido(): void
    {
        $operador = $this->crearUsuarioBasico($this->rolOperador);

        $moduloTramites = Modulo::query()->create(['slug' => 'tramites', 'nombre' => 'Trámites', 'activo' => true]);
        Permiso::query()->create(['modulo_id' => $moduloTramites->id, 'accion' => 'ver']);

        $this->actingAs($operador)
            ->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('Usuarios')
            ->assertDontSee('Trámites');

        $permisoVer = Permiso::query()->where('modulo_id', $moduloTramites->id)->where('accion', 'ver')->firstOrFail();
        $operador->permisos()->sync([$permisoVer->id]);
        $operador->limpiarCachePermisos();

        $this->actingAs($operador)
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('Trámites')
            ->assertDontSee('Usuarios');
    }

    public function test_lista_muestra_ultimo_ingreso_y_ficha_las_sesiones(): void
    {
        $programador = $this->crearProgramador();
        $conIngreso = $this->crearUsuarioBasico($this->rolUsuario, [
            'nombre' => 'Con Ingreso',
            'correo' => 'con.ingreso@centro.prueba',
            'ultimo_acceso' => now()->subDay(),
        ]);
        $sinIngreso = $this->crearUsuarioBasico($this->rolUsuario, [
            'nombre' => 'Sin Ingreso',
            'correo' => 'sin.ingreso@centro.prueba',
            'ultimo_acceso' => null,
        ]);

        SesionAcceso::query()->create([
            'usuario_id' => $conIngreso->id,
            'session_id' => 'sesion-prueba',
            'ingreso_en' => now()->subMinutes(20),
            'ultima_actividad' => now()->subMinutes(5),
            'salida_en' => now(),
            'motivo_salida' => 'cierre_manual',
            'ip' => '127.0.0.1',
        ]);

        $this->actingAs($programador)
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertSee('Último ingreso')
            ->assertSee($conIngreso->ultimo_acceso->format('d/m/Y H:i'))
            ->assertSee('Sin ingreso');

        $this->actingAs($programador)
            ->get(route('usuarios.show', $conIngreso))
            ->assertOk()
            ->assertSee('Sesiones de acceso')
            ->assertSee('127.0.0.1');

        $this->actingAs($programador)
            ->get(route('usuarios.show', $sinIngreso))
            ->assertOk()
            ->assertSee('Este usuario todavía no tiene sesiones registradas.');
    }

    public function test_registro_de_actividad(): void
    {
        $programador = $this->crearProgramador();
        $operador = $this->crearUsuarioBasico($this->rolOperador, ['correo' => 'operador1@centro.prueba']);

        // Edición
        $this->actingAs($programador)->put(route('usuarios.update', $operador), [
            'nombre' => 'Operador Editado',
            'cedula' => $operador->cedula,
            'correo' => 'operador1@centro.prueba',
            'rol_id' => $this->rolOperador->id,
            'activo' => 1,
            'reemplazar_permisos' => 0,
            'orden' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('registro_actividad', [
            'accion' => 'editar_usuario',
            'usuario_afectado_id' => $operador->id,
        ]);

        // Desactivación
        $this->actingAs($programador)->put(route('usuarios.update', $operador), [
            'nombre' => 'Operador Editado',
            'cedula' => $operador->cedula,
            'correo' => 'operador1@centro.prueba',
            'rol_id' => $this->rolOperador->id,
            'activo' => 0,
            'reemplazar_permisos' => 0,
            'orden' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('registro_actividad', [
            'accion' => 'desactivar_usuario',
            'usuario_afectado_id' => $operador->id,
        ]);

        // Activación
        $this->actingAs($programador)->put(route('usuarios.update', $operador), [
            'nombre' => 'Operador Editado',
            'cedula' => $operador->cedula,
            'correo' => 'operador1@centro.prueba',
            'rol_id' => $this->rolOperador->id,
            'activo' => 1,
            'reemplazar_permisos' => 0,
            'orden' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('registro_actividad', [
            'accion' => 'activar_usuario',
            'usuario_afectado_id' => $operador->id,
        ]);

        // Restablecimiento de contraseña
        $this->actingAs($programador)->post(route('usuarios.restablecer-contrasena', $operador))
            ->assertRedirect()
            ->assertSessionHas('contrasena_temporal');

        $this->assertDatabaseHas('registro_actividad', [
            'accion' => 'restablecer_contrasena',
            'usuario_afectado_id' => $operador->id,
        ]);

        // Cambio de rol
        $this->actingAs($programador)->put(route('usuarios.update', $operador), [
            'nombre' => 'Operador Editado',
            'cedula' => $operador->cedula,
            'correo' => 'operador1@centro.prueba',
            'rol_id' => $this->rolAdministrador->id,
            'activo' => 1,
            'reemplazar_permisos' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('registro_actividad', [
            'accion' => 'cambio_rol',
            'usuario_afectado_id' => $operador->id,
        ]);

        $this->assertGreaterThanOrEqual(5, RegistroActividad::query()->where('usuario_afectado_id', $operador->id)->count());
    }
}
