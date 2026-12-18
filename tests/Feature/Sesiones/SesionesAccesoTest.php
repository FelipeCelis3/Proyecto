<?php

namespace Tests\Feature\Sesiones;

use App\Models\Firma;
use App\Models\Role;
use App\Models\SesionAcceso;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use App\Services\SesionAccesoService;
use App\Http\Middleware\RegistrarActividadSesion;
use Database\Seeders\ModuloPermisoSeeder;
use Database\Seeders\PermisosNuevosModulosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SesionesAccesoTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolProgramador;
    protected Role $rolAdministrador;
    protected Role $rolUsuario;
    protected Role $rolOperador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            ['slug' => 'historial_accesos', 'nombre' => 'Historial de accesos', 'activo' => true, 'acciones' => ['ver']],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);
        $this->seed(PermisosNuevosModulosSeeder::class);
    }

    protected function crearUsuario(Role $rol, string $correo, string $cedula, array $extra = []): User
    {
        $usuario = User::factory()->sinCambioObligatorio()->create(array_merge([
            'nombre' => 'Usuario '.$rol->slug,
            'correo' => $correo,
            'cedula' => $cedula,
            'rol_id' => $rol->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
        ], $extra));

        app(PermisosService::class)->copiarPermisosDeRol($usuario);

        return $usuario->fresh();
    }

    protected function crearSesion(User $usuario, array $extra = []): SesionAcceso
    {
        return SesionAcceso::query()->create(array_merge([
            'usuario_id' => $usuario->id,
            'session_id' => 'sesion-'.uniqid(),
            'ingreso_en' => now()->subHour(),
            'ultima_actividad' => now()->subHour(),
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ], $extra));
    }

    public function test_login_registra_la_sesion_y_el_ultimo_acceso(): void
    {
        $usuario = $this->crearUsuario($this->rolAdministrador, 'login@sesiones.prueba', '7200000001', [
            'ultimo_acceso' => null,
        ]);

        $respuesta = $this->post(route('login.store'), [
            'identificador' => 'login@sesiones.prueba',
            'password' => 'Temporal123',
        ]);

        $respuesta->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($usuario);

        $this->assertNotNull($usuario->fresh()->ultimo_acceso);

        $sesion = SesionAcceso::query()->where('usuario_id', $usuario->id)->firstOrFail();
        $this->assertNull($sesion->salida_en);
        $this->assertNotNull($sesion->ingreso_en);
        $this->assertNotNull($sesion->ultima_actividad);
        $this->assertNotNull($sesion->session_id);
        $this->assertSame('127.0.0.1', $sesion->ip);
    }

    public function test_logout_cierra_la_sesion_manual_y_solo_la_actual(): void
    {
        $usuario = $this->crearUsuario($this->rolUsuario, 'logout@sesiones.prueba', '7200000002');
        $sessionIdActual = str_repeat('a', 40);
        $otra = $this->crearSesion($usuario, [
            'session_id' => 'sesion-de-otro-dispositivo',
            'ingreso_en' => now()->subDay(),
            'ultima_actividad' => now()->subDay(),
        ]);
        $actual = $this->crearSesion($usuario, [
            'session_id' => $sessionIdActual,
            'ingreso_en' => now()->subHour(),
            'ultima_actividad' => now()->subHour(),
        ]);

        $request = Request::create('/logout', 'POST');
        $store = app('session')->driver();
        $store->setId($sessionIdActual);
        $request->setLaravelSession($store);

        app(SesionAccesoService::class)->cerrar($usuario, $request, SesionAcceso::MOTIVO_CIERRE_MANUAL);

        $actual->refresh();
        $otra->refresh();

        $this->assertNotNull($actual->salida_en);
        $this->assertSame(SesionAcceso::MOTIVO_CIERRE_MANUAL, $actual->motivo_salida);
        $this->assertNull($otra->salida_en);

        // El cierre por HTTP además termina la autenticación.
        $this->actingAs($usuario)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_el_middleware_actualiza_la_ultima_actividad(): void
    {
        $usuario = $this->crearUsuario($this->rolUsuario, 'actividad@sesiones.prueba', '7200000003');

        $this->actingAs($usuario)->get(route('inicio'))->assertOk();

        $sesion = SesionAcceso::query()->where('usuario_id', $usuario->id)->latest('id')->firstOrFail();
        $sesion->ultima_actividad = now()->subMinutes(15);
        $sesion->save();

        $request = Request::create('/inicio', 'GET');
        $request->setUserResolver(fn () => $usuario);
        $store = app('session')->driver();
        $store->setId($sesion->session_id);
        $request->setLaravelSession($store);

        app(RegistrarActividadSesion::class)->handle($request, fn () => response('ok'));

        $this->assertTrue(
            $sesion->fresh()->ultima_actividad->gt(now()->subMinutes(5)),
            'La última actividad debió actualizarse tras la petición.'
        );
    }

    public function test_comando_cierra_solo_las_sesiones_vencidas(): void
    {
        config(['sesiones.minutos_inactividad' => 30]);

        $usuario = $this->crearUsuario($this->rolUsuario, 'vencida@sesiones.prueba', '7200000004');
        $haceDosHoras = now()->subHours(2);

        $vencida = $this->crearSesion($usuario, [
            'ingreso_en' => $haceDosHoras,
            'ultima_actividad' => $haceDosHoras,
        ]);
        $reciente = $this->crearSesion($usuario, [
            'ingreso_en' => now()->subMinutes(5),
            'ultima_actividad' => now()->subMinutes(5),
        ]);

        $this->artisan('sesiones:cerrar-vencidas')->assertExitCode(0);

        $vencida->refresh();
        $reciente->refresh();

        $this->assertNotNull($vencida->salida_en);
        $this->assertSame(SesionAcceso::MOTIVO_SESION_EXPIRADA, $vencida->motivo_salida);
        $this->assertSame(
            $vencida->ultima_actividad->copy()->addMinutes(30)->toDateTimeString(),
            $vencida->salida_en->toDateTimeString()
        );
        $this->assertNull($reciente->salida_en);
        $this->assertNull($reciente->motivo_salida);
    }

    public function test_historial_de_accesos_respeta_permisos_y_muestra_y_filtra_sesiones(): void
    {
        $programador = $this->crearUsuario($this->rolProgramador, 'prog@sesiones.prueba', '7200000005');
        $administrador = $this->crearUsuario($this->rolAdministrador, 'admin@sesiones.prueba', '7200000006');
        $operador = $this->crearUsuario($this->rolOperador, 'op@sesiones.prueba', '7200000007');
        $usuario = $this->crearUsuario($this->rolUsuario, 'persona@sesiones.prueba', '7200000008');

        $manual = $this->crearSesion($usuario, [
            'ingreso_en' => now()->subHours(3),
            'ultima_actividad' => now()->subHours(3),
            'salida_en' => now()->subHours(2),
            'motivo_salida' => SesionAcceso::MOTIVO_CIERRE_MANUAL,
        ]);
        $expirada = $this->crearSesion($usuario, [
            'ingreso_en' => now()->subDays(2),
            'ultima_actividad' => now()->subDays(2),
            'salida_en' => now()->subDays(2)->addMinutes(30),
            'motivo_salida' => SesionAcceso::MOTIVO_SESION_EXPIRADA,
        ]);
        $abierta = $this->crearSesion($usuario, [
            'ingreso_en' => now()->subMinutes(10),
            'ultima_actividad' => now()->subMinutes(2),
        ]);

        foreach ([$programador, $administrador] as $actor) {
            $this->actingAs($actor)
                ->get(route('historial_accesos.index'))
                ->assertOk()
                ->assertSee('Historial de accesos')
                ->assertSee($usuario->nombre)
                ->assertSee($usuario->cedula)
                ->assertSee('Cierre manual')
                ->assertSee('Sesión expirada')
                ->assertSee('En curso');
        }

        $this->actingAs($operador)->get(route('historial_accesos.index'))->assertForbidden();

        $this->actingAs($administrador)
            ->get(route('historial_accesos.index', ['estado' => 'cerrada']))
            ->assertOk()
            ->assertViewHas('sesiones', fn ($sesiones) => $sesiones->total() === 2);

        $this->actingAs($administrador)
            ->get(route('historial_accesos.index', ['estado' => 'abierta', 'q' => '7200000008']))
            ->assertOk()
            ->assertViewHas('sesiones', fn ($sesiones) => $sesiones->total() === 1)
            ->assertSee($abierta->ip);

        $this->actingAs($administrador)
            ->get(route('historial_accesos.index', ['q' => '7200000008']))
            ->assertOk()
            ->assertViewHas('sesiones', fn ($sesiones) => $sesiones->total() === 3);

        $this->actingAs($administrador)
            ->get(route('historial_accesos.index', ['desde' => now()->subDay()->toDateString()]))
            ->assertOk()
            ->assertViewHas('sesiones', function ($sesiones) use ($manual) {
                return $sesiones->pluck('id')->contains($manual->id)
                    && ! $sesiones->pluck('id')->contains(
                        SesionAcceso::query()->where('motivo_salida', SesionAcceso::MOTIVO_SESION_EXPIRADA)->value('id')
                    );
            });
    }

    public function test_nuevo_ingreso_marca_la_sesion_anterior_como_reemplazada(): void
    {
        $usuario = $this->crearUsuario($this->rolAdministrador, 'reemplazo@sesiones.prueba', '7200000009');
        $anterior = $this->crearSesion($usuario, [
            'ingreso_en' => now()->subHours(2),
            'ultima_actividad' => now()->subHour(),
        ]);

        $this->post(route('login.store'), [
            'identificador' => 'reemplazo@sesiones.prueba',
            'password' => 'Temporal123',
        ])->assertRedirect(route('inicio'));

        $anterior->refresh();
        $this->assertNotNull($anterior->salida_en);
        $this->assertSame(SesionAcceso::MOTIVO_REEMPLAZADA, $anterior->motivo_salida);

        $activas = SesionAcceso::query()
            ->where('usuario_id', $usuario->id)
            ->whereNull('salida_en')
            ->get();

        $this->assertCount(1, $activas);
        $this->assertNotSame($anterior->id, $activas->first()->id);
    }

    public function test_las_cuentas_de_cliente_permiten_varias_sesiones_simultaneas(): void
    {
        $usuario = $this->crearUsuario($this->rolUsuario, 'firma@sesiones.prueba', '7200000010');
        $usuario->forceFill(['password' => \Illuminate\Support\Facades\Hash::make('Temporal123')])->save();

        $firma = Firma::query()->create([
            'nombre' => 'Firma Multisesion',
            'nombre_normalizado' => app(FirmaService::class)->normalizar('Firma Multisesion'),
            'operador_id' => null,
            'activa' => true,
            'verificada_en' => now(),
        ]);
        $usuario->forceFill(['firma_id' => $firma->id])->save();

        $anterior = $this->crearSesion($usuario, [
            'session_id' => 'otro-dispositivo',
            'ingreso_en' => now()->subHours(2),
            'ultima_actividad' => now()->subHour(),
        ]);

        $this->post(route('login.store'), [
            'identificador' => 'Firma Multisesion',
            'password' => 'Temporal123',
        ])->assertRedirect(route('radicaciones.index'));

        $anterior->refresh();
        $this->assertNull($anterior->salida_en);

        $activas = SesionAcceso::query()
            ->where('usuario_id', $usuario->id)
            ->whereNull('salida_en')
            ->get();

        $this->assertCount(2, $activas);
    }
}
