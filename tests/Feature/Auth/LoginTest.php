<?php

namespace Tests\Feature\Auth;

use App\Models\Firma;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolUsuario;
    protected Role $rolAdministrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);
        Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
    }

    protected function crearCliente(string $correo, string $nombreFirma, string $password = 'Temporal123'): array
    {
        $firma = Firma::query()->create([
            'nombre' => $nombreFirma,
            'nombre_normalizado' => app(FirmaService::class)->normalizar($nombreFirma),
            'operador_id' => null,
            'activa' => true,
        ]);

        $usuario = User::factory()->sinCambioObligatorio()->create([
            'correo' => $correo,
            'correo_acceso' => $correo,
            'firma_id' => $firma->id,
            'rol_id' => $this->rolUsuario->id,
            'activo' => true,
            'password' => Hash::make($password),
            'ultimo_acceso' => null,
        ]);

        return [$usuario, $firma];
    }

    public function test_login_personal_por_correo_redirige_y_guarda_ultimo_acceso(): void
    {
        $usuario = User::factory()->sinCambioObligatorio()->create([
            'correo' => 'admin@centro.prueba',
            'rol_id' => $this->rolAdministrador->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
            'ultimo_acceso' => null,
        ]);

        $respuesta = $this->post(route('login.store'), [
            'identificador' => 'admin@centro.prueba',
            'password' => 'Temporal123',
        ]);

        $respuesta->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($usuario);
        $this->assertNotNull($usuario->fresh()->ultimo_acceso);
    }

    public function test_login_cliente_por_firma(): void
    {
        [$usuario] = $this->crearCliente('cliente@centro.prueba', 'Firma Cliente');

        $respuesta = $this->post(route('login.store'), [
            'identificador' => '  firma   CLIENTE ',
            'password' => 'Temporal123',
        ]);

        $respuesta->assertRedirect(route('radicaciones.index'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_login_cliente_por_correo_de_acceso(): void
    {
        [$usuario] = $this->crearCliente('acceso@centro.prueba', 'Firma Correo');

        $respuesta = $this->post(route('login.store'), [
            'identificador' => ' ACCESO@centro.prueba ',
            'password' => 'Temporal123',
        ]);

        $respuesta->assertRedirect(route('radicaciones.index'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_correo_de_contacto_de_una_radicacion_no_sirve_para_ingresar(): void
    {
        [$usuario, $firma] = $this->crearCliente('acceso@centro.prueba', 'Firma Correo');

        $operadora = User::factory()->sinCambioObligatorio()->create([
            'correo' => 'operadora@centro.prueba',
            'rol_id' => Role::query()->where('slug', 'operador')->value('id'),
            'password' => Hash::make('Temporal123'),
        ]);

        Radicacion::query()->create([
            'numero' => 'RAD-2026-900001',
            'usuario_id' => $usuario->id,
            'operador_id' => $operadora->id,
            'firma_id' => $firma->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'titular_correo' => 'aporte@correo.com',
            'datos_formulario' => [],
            'identificador_envio' => 'login-correo-1',
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'identificador' => 'aporte@correo.com',
            'password' => 'Temporal123',
        ])->assertSessionHasErrors('identificador');

        $this->assertGuest();
    }

    public function test_credenciales_incorrectas_muestran_error_generico(): void
    {
        $this->crearCliente('usuario@centro.prueba', 'Firma Prueba');

        $respuesta = $this->from(route('login'))->post(route('login.store'), [
            'identificador' => 'usuario@centro.prueba',
            'password' => 'incorrecta',
        ]);

        $respuesta->assertRedirect(route('login'));
        $respuesta->assertSessionHasErrors('identificador');
        $this->assertStringContainsString('no son correctos', session('errors')->first('identificador'));
        $this->assertGuest();
    }

    public function test_bloqueo_por_demasiados_intentos_muestra_tiempo_de_espera(): void
    {
        $identificador = 'bloqueo@centro.prueba';
        $this->crearCliente($identificador, 'Firma Bloqueo');

        $llave = 'login-firma:'.Str::transliterate(Str::lower($identificador)).'|127.0.0.1';
        RateLimiter::clear($llave);
        RateLimiter::clear('login-ip:127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'identificador' => $identificador,
                'password' => 'incorrecta',
            ]);
        }

        $respuesta = $this->from(route('login'))->post(route('login.store'), [
            'identificador' => $identificador,
            'password' => 'incorrecta',
        ]);

        $respuesta->assertRedirect(route('login'));
        $respuesta->assertSessionHasErrors('identificador');
        $this->assertStringContainsString('Demasiados intentos. Inténtalo de nuevo en', session('errors')->first('identificador'));
        $this->assertGuest();
    }

    public function test_personal_inactivo_recibe_error_generico_y_no_ingresa(): void
    {
        User::factory()->sinCambioObligatorio()->inactivo()->create([
            'correo' => 'inactivo@centro.prueba',
            'rol_id' => $this->rolAdministrador->id,
            'password' => Hash::make('Temporal123'),
        ]);

        $respuesta = $this->from(route('login'))->post(route('login.store'), [
            'identificador' => 'inactivo@centro.prueba',
            'password' => 'Temporal123',
        ]);

        $respuesta->assertRedirect(route('login'));
        $respuesta->assertSessionHasErrors('identificador');
        $this->assertGuest();
    }

    public function test_cierre_de_sesion(): void
    {
        $usuario = User::factory()->sinCambioObligatorio()->create();

        $this->actingAs($usuario);

        $respuesta = $this->post(route('logout'));

        $respuesta->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
