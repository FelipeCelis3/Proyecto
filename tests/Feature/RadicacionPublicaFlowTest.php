<?php

namespace Tests\Feature;

use App\Mail\NuevaRadicacionCentroMail;
use App\Models\Firma;
use App\Models\Modulo;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use App\Services\RadicacionClienteService;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RadicacionPublicaFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function cliente(): User
    {
        Role::query()->firstOrCreate(['slug' => 'usuario'], ['nombre' => 'Usuario']);
        config(['modulos' => [
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
        ]]);
        $this->seed(ModuloPermisoSeeder::class);

        $rol = Role::query()->where('slug', 'usuario')->firstOrFail();
        $modulo = Modulo::query()->where('slug', 'radicaciones')->firstOrFail();
        $permiso = $modulo->permisos()->where('accion', 'ver')->firstOrFail();
        $rol->permisos()->syncWithoutDetaching([$permiso->id]);

        $firma = Firma::query()->create([
            'nombre' => 'Firma Flujo',
            'nombre_normalizado' => app(FirmaService::class)->normalizar('Firma Flujo'),
            'activa' => true,
        ]);

        $usuario = User::factory()->sinCambioObligatorio()->create([
            'rol_id' => $rol->id,
            'nombre' => 'Usuario Flujo',
            'cedula' => '1000000001',
            'correo' => 'flujo@correo.com',
            'firma_id' => $firma->id,
            'password' => Hash::make('Temporal123'),
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($usuario);
        $usuario->permisos()->syncWithoutDetaching([$permiso->id]);
        $usuario->limpiarCachePermisos();

        return $usuario;
    }

    protected function abrirFormulario(User $usuario): string
    {
        $respuesta = $this->actingAs($usuario)->get(route('radicacion.publica.create'));
        $respuesta->assertOk();

        return (string) $this->app['session.store']->get('radicacion_publica_uuid');
    }

    protected function datos(string $uuid): array
    {
        return [
            'formulario_uuid' => $uuid,
            'abogado_nombre' => 'Abogado Prueba',
            'abogado_cedula' => '12345678',
            'abogado_tarjeta_profesional' => 'TP-123',
            'nombre' => 'Titular Prueba',
            'cedula' => '87654321',
            'correo' => 'titular@ejemplo.com',
            'correo_confirmacion' => 'titular@ejemplo.com',
            'celular' => '3001234567',
            'tipo_proceso' => 'insolvencia_persona_natural',
            'area' => '',
        ];
    }

    protected function enviar(User $usuario, array $datos, array $archivos = [], array $server = [])
    {
        return $this->actingAs($usuario)->call(
            'POST',
            route('radicacion.publica.store'),
            $datos,
            [],
            $archivos ? ['archivos' => $archivos] : [],
            $server
        );
    }

    protected function mensajeExito(string $numero): string
    {
        return str_replace(':numero', $numero, (string) config('radicacion.mensaje_exito_cliente'));
    }

    public function test_envio_sin_archivos_devuelve_302_muestra_error_y_conserva_datos(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);

        $respuesta = $this->enviar($usuario, $this->datos($uuid));
        $respuesta->assertStatus(302);
        $respuesta->assertRedirect(route('radicacion.publica.create'));
        $respuesta->assertSessionHasErrors(['archivos']);
        $respuesta->assertSessionHasInput('abogado_nombre', 'Abogado Prueba');
        $this->assertDatabaseCount('radicaciones', 0);

        $formulario = $this->actingAs($usuario)->get(route('radicacion.publica.create'));
        $formulario->assertOk();
        $formulario->assertSee('Revisa el formulario: hay campos por completar o corregir.');
        $formulario->assertSee('Adjunta al menos un archivo.');
        $formulario->assertSee('value="Abogado Prueba"', false);
    }

    public function test_campos_vacios_muestra_aviso_errores_y_enlaces_al_campo(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);
        $datos = array_merge($this->datos($uuid), [
            'abogado_nombre' => '',
            'nombre' => '',
            'correo' => '',
            'correo_confirmacion' => '',
            'tipo_proceso' => '',
        ]);

        $respuesta = $this->enviar($usuario, $datos, [UploadedFile::fake()->createWithContent('soporte.pdf', '%PDF-1.4 soporte')]);
        $respuesta->assertStatus(302);
        $respuesta->assertRedirect(route('radicacion.publica.create'));
        $respuesta->assertSessionHasErrors(['abogado_nombre', 'nombre', 'correo', 'correo_confirmacion', 'tipo_proceso']);
        $this->assertDatabaseCount('radicaciones', 0);

        $formulario = $this->actingAs($usuario)->get(route('radicacion.publica.create'));
        $formulario->assertSee('Revisa el formulario: hay campos por completar o corregir.');
        $formulario->assertSee('href="#abogado_nombre"', false);
        $formulario->assertSee('Escribe el nombre del abogado.');
        $formulario->assertSee('rad-field is-error', false);
    }

    public function test_envio_con_archivo_pequeno_crea_radicacion_y_muestra_mensaje_una_sola_vez(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);
        $archivo = UploadedFile::fake()->createWithContent('soporte.pdf', '%PDF-1.4 soporte pequeño');
        Mail::fake();

        $respuesta = $this->enviar($usuario, $this->datos($uuid), [$archivo]);
        $respuesta->assertStatus(302);
        $radicacion = Radicacion::query()->firstOrFail();
        $respuesta->assertRedirect(route('radicaciones.index', ['radicacion' => $radicacion->id]));
        $respuesta->assertSessionHas('estado', $this->mensajeExito($radicacion->numero));
        $this->assertSame($usuario->firma_id, $radicacion->firma_id);
        $this->assertNull($radicacion->operador_id);
        $this->assertNull($radicacion->asesor_id);
        $this->assertCount(1, $radicacion->archivos);
        Mail::assertSent(NuevaRadicacionCentroMail::class, 1);
        $this->assertArrayNotHasKey('correo_centro_error', $radicacion->datos_formulario ?? []);

        $destino = $this->actingAs($usuario)->get($respuesta->headers->get('Location'));
        $destino->assertOk();
        $destino->assertSee('Mis radicaciones');
        $destino->assertSee($radicacion->numero);
        $destino->assertSee('Por asignar');
        $destino->assertSee($this->mensajeExito($radicacion->numero), false);

        $segunda = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $segunda->assertOk();
        $segunda->assertDontSee($this->mensajeExito($radicacion->numero), false);
    }

    public function test_fallo_del_correo_al_centro_no_bloquea_la_radicacion(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP caído'));

        $respuesta = $this->enviar($usuario, $this->datos($uuid), [UploadedFile::fake()->createWithContent('soporte.pdf', '%PDF-1.4')]);
        $respuesta->assertStatus(302);
        $radicacion = Radicacion::query()->firstOrFail();
        $respuesta->assertRedirect(route('radicaciones.index', ['radicacion' => $radicacion->id]));
        $respuesta->assertSessionHas('estado', $this->mensajeExito($radicacion->numero));
        $this->assertArrayHasKey('correo_centro_error', $radicacion->fresh()->datos_formulario ?? []);
    }

    public function test_archivo_que_supera_el_limite_de_la_aplicacion_muestra_error(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);
        $grande = UploadedFile::fake()->create('grande.pdf', 204801, 'application/pdf');

        $respuesta = $this->enviar($usuario, $this->datos($uuid), [$grande]);
        $respuesta->assertStatus(302);
        $respuesta->assertRedirect(route('radicacion.publica.create'));
        $respuesta->assertSessionHasErrors();
        $this->assertDatabaseCount('radicaciones', 0);

        $formulario = $this->actingAs($usuario)->get(route('radicacion.publica.create'));
        $formulario->assertSee('Uno de los archivos supera el tamaño permitido.');
    }

    public function test_envio_con_archivo_que_supera_post_max_size_muestra_mensaje_claro(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);
        $tamano = ((int) ini_get('post_max_size')) * 1024 * 1024 * 1024 + 1;

        $respuesta = $this->enviar($usuario, $this->datos($uuid), [], ['CONTENT_LENGTH' => (string) $tamano]);
        $respuesta->assertStatus(302);
        $respuesta->assertRedirect(route('radicacion.publica.create', ['error' => 'post_size']));
        $this->assertDatabaseCount('radicaciones', 0);

        $formulario = $this->actingAs($usuario)->get(route('radicacion.publica.create', ['error' => 'post_size']));
        $formulario->assertOk();
        $formulario->assertSee('Los archivos superan el tamaño máximo permitido');
    }

    public function test_uuid_invalido_devuelve_302_y_muestra_mensaje(): void
    {
        $usuario = $this->cliente();
        $this->abrirFormulario($usuario);

        $respuesta = $this->enviar($usuario, $this->datos('uuid-invalido'));
        $respuesta->assertStatus(302);
        $respuesta->assertRedirect(route('radicacion.publica.create'));
        $respuesta->assertSessionHasErrors(['general']);

        $formulario = $this->actingAs($usuario)->get(route('radicacion.publica.create'));
        $formulario->assertSee('La sesión del formulario expiró o no es válida.');
    }

    public function test_error_interno_muestra_mensaje_amable_y_no_pierde_datos(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);

        $servicio = \Mockery::mock(RadicacionClienteService::class);
        $servicio->shouldReceive('crearDesdeCliente')->once()->andThrow(new \RuntimeException('fallo simulado'));
        $this->app->instance(RadicacionClienteService::class, $servicio);

        $respuesta = $this->enviar($usuario, $this->datos($uuid), [UploadedFile::fake()->createWithContent('soporte.pdf', '%PDF-1.4')]);
        $respuesta->assertStatus(302);
        $respuesta->assertRedirect(route('radicacion.publica.create'));
        $respuesta->assertSessionHasInput('abogado_nombre', 'Abogado Prueba');

        $formulario = $this->actingAs($usuario)->get(route('radicacion.publica.create'));
        $formulario->assertSee('No pudimos procesar tu solicitud. Intenta de nuevo en unos minutos.');
        $formulario->assertSee('value="Titular Prueba"', false);
    }

    public function test_doble_envio_con_el_mismo_uuid_no_duplica_la_radicacion(): void
    {
        $usuario = $this->cliente();
        $uuid = $this->abrirFormulario($usuario);
        $datos = $this->datos($uuid);
        $archivo = fn () => UploadedFile::fake()->createWithContent('soporte.pdf', '%PDF-1.4 doble');

        $primera = $this->enviar($usuario, $datos, [$archivo()]);
        $radicacion = Radicacion::query()->firstOrFail();
        $primera->assertRedirect(route('radicaciones.index', ['radicacion' => $radicacion->id]));

        $this->app['session.store']->put('radicacion_publica_uuid', $uuid);
        $segunda = $this->enviar($usuario, $datos, [$archivo()]);
        $segunda->assertRedirect(route('radicaciones.index', ['radicacion' => $radicacion->id]));

        $this->assertDatabaseCount('radicaciones', 1);
    }
}