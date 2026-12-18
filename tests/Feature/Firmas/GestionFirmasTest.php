<?php

namespace Tests\Feature\Firmas;

use App\Models\Firma;
use App\Models\Radicacion;
use App\Models\RegistroActividad;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use Database\Seeders\ModuloPermisoSeeder;
use Database\Seeders\PermisosNuevosModulosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GestionFirmasTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolProgramador;
    protected Role $rolAdministrador;
    protected Role $rolOperador;
    protected Role $rolUsuario;

    protected User $programador;
    protected User $administrador;
    protected User $operadorSinPermisos;
    protected User $usuarioSinPermisos;
    protected User $operadoraUno;
    protected User $operadoraDos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            ['slug' => 'firmas', 'nombre' => 'Firmas', 'activo' => true, 'acciones' => ['ver', 'crear', 'editar']],
            ['slug' => 'historial_accesos', 'nombre' => 'Historial de accesos', 'activo' => true, 'acciones' => ['ver']],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);
        $this->seed(PermisosNuevosModulosSeeder::class);

        $this->programador = $this->crearUsuario($this->rolProgramador, 'prog@firmas.prueba', '7000000001');
        $this->administrador = $this->crearUsuario($this->rolAdministrador, 'admin@firmas.prueba', '7000000002');
        $this->operadorSinPermisos = $this->crearUsuario($this->rolOperador, 'op@firmas.prueba', '7000000003');
        $this->usuarioSinPermisos = $this->crearUsuario($this->rolUsuario, 'user@firmas.prueba', '7000000004');

        $this->operadoraUno = $this->crearUsuario($this->rolOperador, 'operadora1@firmas.prueba', '2000000001', ['orden' => 1]);
        $this->operadoraDos = $this->crearUsuario($this->rolOperador, 'operadora2@firmas.prueba', '2000000002', ['orden' => 2]);
    }

    protected function crearUsuario(Role $rol, string $correo, string $cedula, array $extra = []): User
    {
        $usuario = User::factory()->sinCambioObligatorio()->create(array_merge([
            'nombre' => 'Usuario '.$rol->slug.' '.$cedula,
            'correo' => $correo,
            'cedula' => $cedula,
            'rol_id' => $rol->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
        ], $extra));

        app(PermisosService::class)->copiarPermisosDeRol($usuario);

        return $usuario->fresh();
    }

    protected function crearFirma(string $nombre, User $operador, bool $activa = true): Firma
    {
        return Firma::query()->create([
            'nombre' => $nombre,
            'nombre_normalizado' => app(FirmaService::class)->normalizar($nombre),
            'operador_id' => $operador->id,
            'activa' => $activa,
        ]);
    }

    protected function datosFirma(array $override = []): array
    {
        return array_merge([
            'nombre' => 'Firma Nueva',
        ], $override);
    }

    public function test_programador_y_administrador_ven_firmas_y_los_demas_reciben_403(): void
    {
        $firma = $this->crearFirma('Firma Visible', $this->operadoraUno);

        foreach ([$this->programador, $this->administrador] as $actor) {
            $this->actingAs($actor)
                ->get(route('firmas.index'))
                ->assertOk()
                ->assertSee('Firma Visible');
        }

        foreach ([$this->operadorSinPermisos, $this->usuarioSinPermisos] as $actor) {
            $this->actingAs($actor)->get(route('firmas.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('firmas.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('firmas.store'), $this->datosFirma())->assertForbidden();
        }

        $this->assertSame(1, Firma::query()->count());
    }

    public function test_crear_firma_sin_operadora_la_deja_rotativa_sin_consumir_rotacion(): void
    {
        $respuesta = $this->actingAs($this->administrador)
            ->post(route('firmas.store'), $this->datosFirma(['nombre' => '  Firma   Rotación  ']));

        $respuesta->assertRedirect(route('firmas.index'));
        $respuesta->assertSessionHas('estado');

        $firma = Firma::query()->firstOrFail();
        $this->assertSame('Firma Rotación', $firma->nombre);
        $this->assertSame('firma rotacion', $firma->nombre_normalizado);
        $this->assertNull($firma->operador_id);
        $this->assertTrue($firma->esRotativa());
        $this->assertTrue($firma->activa);

        // Crear una firma rotativa no mueve el contador global.
        $this->assertSame(0, \App\Models\ContadorAsignacion::query()->count());

        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $this->administrador->id,
            'accion' => 'firma.creada',
        ]);
    }

    public function test_crear_firma_con_operadora_especifica(): void
    {
        $this->actingAs($this->administrador)
            ->post(route('firmas.store'), $this->datosFirma([
                'nombre' => 'Firma Asignada',
                'operador_id' => $this->operadoraDos->id,
            ]))->assertSessionHasNoErrors();

        $this->assertSame($this->operadoraDos->id, Firma::query()->firstOrFail()->operador_id);
    }

    public function test_no_permite_firmas_duplicadas_por_nombre_normalizado(): void
    {
        $this->crearFirma('Firma Única', $this->operadoraUno);

        $this->actingAs($this->administrador)
            ->post(route('firmas.store'), $this->datosFirma(['nombre' => '  firma   unica ']))
            ->assertSessionHasErrors('nombre_normalizado');

        $this->assertSame(1, Firma::query()->count());
    }

    public function test_no_permite_asignar_operadora_inactiva_o_usuario_que_no_es_operador(): void
    {
        $operadoraInactiva = $this->crearUsuario(
            $this->rolOperador,
            'inactiva@firmas.prueba',
            '2000000003',
            ['orden' => 3, 'activo' => false]
        );

        $this->actingAs($this->administrador)
            ->post(route('firmas.store'), $this->datosFirma([
                'nombre' => 'Firma Inactiva',
                'operador_id' => $operadoraInactiva->id,
            ]))->assertSessionHasErrors('operador_id');

        $this->actingAs($this->administrador)
            ->post(route('firmas.store'), $this->datosFirma([
                'nombre' => 'Firma Usuario',
                'operador_id' => $this->usuarioSinPermisos->id,
            ]))->assertSessionHasErrors('operador_id');

        $this->assertSame(0, Firma::query()->count());
    }

    public function test_editar_nombre_y_operadora(): void
    {
        $firma = $this->crearFirma('Firma Original', $this->operadoraUno);

        $this->actingAs($this->administrador)
            ->put(route('firmas.update', $firma), [
                'nombre' => 'Firma Editada',
                'operador_id' => $this->operadoraDos->id,
            ])->assertRedirect(route('firmas.index'))->assertSessionHasNoErrors();

        $firma->refresh();
        $this->assertSame('Firma Editada', $firma->nombre);
        $this->assertSame('firma editada', $firma->nombre_normalizado);
        $this->assertSame($this->operadoraDos->id, $firma->operador_id);
        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $this->administrador->id,
            'accion' => 'firma.actualizada',
        ]);
    }

    public function test_fijar_operadora_a_una_firma_rotativa(): void
    {
        $firma = $this->crearFirma('Firma Rotativa', $this->operadoraUno);
        $firma->operador_id = null;
        $firma->save();

        $this->actingAs($this->administrador)
            ->put(route('firmas.update', $firma), [
                'nombre' => 'Firma Rotativa',
                'operador_id' => $this->operadoraDos->id,
            ])->assertRedirect(route('firmas.index'))->assertSessionHasNoErrors();

        $firma->refresh();
        $this->assertSame($this->operadoraDos->id, $firma->operador_id);
        $this->assertTrue($firma->esFija());
    }

    public function test_soltar_la_operadora_vuelve_la_firma_a_rotativa(): void
    {
        $firma = $this->crearFirma('Firma Fija', $this->operadoraUno);

        $this->actingAs($this->administrador)
            ->put(route('firmas.update', $firma), [
                'nombre' => 'Firma Fija',
                'operador_id' => '',
            ])->assertRedirect(route('firmas.index'))->assertSessionHasNoErrors();

        $firma->refresh();
        $this->assertNull($firma->operador_id);
        $this->assertTrue($firma->esRotativa());
    }

    public function test_reasignar_una_firma_no_cambia_las_radicaciones_existentes(): void
    {
        $firma = $this->crearFirma('Firma Histórica', $this->operadoraUno);

        $radicacion = Radicacion::query()->create([
            'numero' => 'RAD-2026-900001',
            'usuario_id' => $this->usuarioSinPermisos->id,
            'operador_id' => $this->operadoraUno->id,
            'firma_id' => $firma->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'datos_formulario' => [],
            'identificador_envio' => 'firma-historica-1',
        ]);

        $this->actingAs($this->administrador)
            ->put(route('firmas.update', $firma), [
                'nombre' => 'Firma Reasignada',
                'operador_id' => $this->operadoraDos->id,
            ])->assertRedirect(route('firmas.index'))->assertSessionHasNoErrors();

        $this->assertSame($this->operadoraUno->id, $radicacion->fresh()->operador_id);
        $this->assertSame($this->operadoraDos->id, $firma->fresh()->operador_id);
    }

    public function test_lista_muestra_el_tipo_fija_o_rotativa(): void
    {
        $this->crearFirma('Firma Con Operadora', $this->operadoraUno);

        $rotativa = $this->crearFirma('Firma Sin Operadora', $this->operadoraUno);
        $rotativa->operador_id = null;
        $rotativa->save();

        $respuesta = $this->actingAs($this->administrador)->get(route('firmas.index'));

        $respuesta->assertOk();
        $respuesta->assertSee('Fija');
        $respuesta->assertSee('Rotativa');
        $respuesta->assertSee('Rota entre operadoras activas');
    }

    public function test_desactivar_conserva_la_firma_y_su_historial(): void
    {
        $firma = $this->crearFirma('Firma Histórica', $this->operadoraUno);

        $this->actingAs($this->administrador)
            ->post(route('firmas.desactivar', $firma))
            ->assertRedirect(route('firmas.index'));

        $firma->refresh();
        $this->assertFalse($firma->activa);
        $this->assertDatabaseHas('firmas', ['id' => $firma->id, 'activa' => false]);
        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $this->administrador->id,
            'accion' => 'firma.desactivada',
        ]);

        // Desactivar de nuevo no falla ni duplica el registro.
        $this->actingAs($this->administrador)
            ->post(route('firmas.desactivar', $firma))
            ->assertRedirect(route('firmas.index'));

        $this->assertSame(
            1,
            RegistroActividad::query()->where('accion', 'firma.desactivada')->count()
        );
    }

    public function test_lista_filtra_por_nombre_y_estado_con_contadores(): void
    {
        $activa = $this->crearFirma('Firma Activa', $this->operadoraUno);
        $inactiva = $this->crearFirma('Firma Apagada', $this->operadoraDos, false);

        $respuesta = $this->actingAs($this->administrador)->get(route('firmas.index', ['q' => 'activa']));
        $respuesta->assertOk();
        $respuesta->assertSee($activa->nombre);
        $respuesta->assertDontSee($inactiva->nombre);
        $respuesta->assertViewHas('totalActivas', 1);
        $respuesta->assertViewHas('totalInactivas', 1);

        $this->actingAs($this->administrador)
            ->get(route('firmas.index', ['activa' => 'inactivas']))
            ->assertSee($inactiva->nombre)
            ->assertDontSee($activa->nombre);
    }
}
