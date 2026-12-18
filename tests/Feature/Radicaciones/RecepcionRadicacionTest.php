<?php

namespace Tests\Feature\Radicaciones;

use App\Models\Firma;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use App\Notifications\EnlaceFirmaNotification;
use App\Notifications\RadicacionConfirmacionNotification;
use App\Services\FirmaService;
use App\Services\PermisosService;
use Database\Seeders\ModuloPermisoSeeder;
use Database\Seeders\PermisosNuevosModulosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecepcionRadicacionTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolUsuario;
    protected Role $rolOperador;
    protected Role $rolAdministrador;

    protected function setUp(): void
    {
        parent::setUp();

        config(['radicacion.enviar_confirmacion_a_la_persona' => true]);

        Notification::fake();

        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            ['slug' => 'firmas', 'nombre' => 'Firmas', 'activo' => true, 'acciones' => ['ver', 'crear', 'editar']],
        ]]);
        $this->seed(ModuloPermisoSeeder::class);
        $this->seed(PermisosNuevosModulosSeeder::class);
        $modRad = \App\Models\Modulo::where('slug', 'radicaciones')->first();
        $permVer = $modRad?->permisos()->where('accion', 'ver')->first();
        if ($permVer) {
            $this->rolUsuario->permisos()->syncWithoutDetaching([$permVer->id]);
        }

        config(['radicacion.campos_sistema' => [
            'nombre' => 'nombre',
            'correo' => 'correo',
            'cedula' => 'cedula',
            'firma' => 'firma',
            'tipo_proceso' => 'tipo_proceso',
            'area' => 'area',
        ]]);
        config(['radicacion.webhook_secret' => 'secreto-prueba']);
        config(['radicacion.webhook_header' => 'X-Radicacion-Firma']);
        config(['radicacion.ips_permitidas' => []]);
    }

    protected function crearOperadora(int $orden, bool $activa = true, string $sufijo = ''): User
    {
        $u = User::factory()->sinCambioObligatorio()->create([
            'nombre' => "Operadora {$orden} {$sufijo}",
            'correo' => "op{$orden}{$sufijo}@centro.prueba",
            'cedula' => '2'.str_pad((string) $orden, 8, '0', STR_PAD_LEFT).($sufijo === '' ? '0' : (string) ord($sufijo)),
            'rol_id' => $this->rolOperador->id,
            'activo' => $activa,
            'orden' => $orden,
            'password' => Hash::make('Temporal123'),
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($u);

        return $u;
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

    protected function crearFirmaRotativa(string $nombre, bool $activa = true): Firma
    {
        return Firma::query()->create([
            'nombre' => $nombre,
            'nombre_normalizado' => app(FirmaService::class)->normalizar($nombre),
            'operador_id' => null,
            'activa' => $activa,
        ]);
    }

    protected function payload(array $override = []): array
    {
        return array_merge([
            'identificador_envio' => 'env-'.Str::random(10),
            'nombre' => 'Persona Prueba',
            'correo' => 'persona@correo.com',
            'cedula' => '1234567890',
            'firma' => 'Firma de prueba',
            'tipo_proceso' => Radicacion::TIPO_INSOLVENCIA_PERSONA_NATURAL,
        ], $override);
    }

    protected function postFirmado(array $payload, ?string $secreto = null)
    {
        $json = json_encode($payload);
        $secreto = $secreto ?? (string) config('radicacion.webhook_secret');
        $firma = hash_hmac('sha256', $json, $secreto);

        return $this->call('POST', '/api/radicaciones/recepcion', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RADICACION_FIRMA' => 'sha256='.$firma,
        ], $json);
    }

    protected function cuentaDe(Firma $firma): User
    {
        return User::query()->findOrFail($firma->fresh()->user_id);
    }

    public function test_rechaza_firma_invalida(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload(), 'secreto-malo')->assertStatus(401);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_sin_firma(): void
    {
        $this->crearOperadora(1);
        $payload = $this->payload();

        $this->call('POST', '/api/radicaciones/recepcion', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], json_encode($payload))->assertStatus(401);

        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_firma_valida_crea_radicacion_cuenta_y_etapas(): void
    {
        $operadora = $this->crearOperadora(1);

        $response = $this->postFirmado($this->payload());

        $response->assertStatus(201);
        $response->assertJsonPath('radicacion.estado', Radicacion::ESTADO_EN_PROCESO);

        $firma = Firma::query()->firstOrFail();
        $this->assertSame('Firma de prueba', $firma->nombre);

        $this->assertSame(0, User::query()->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))->count());

        $radicacion = Radicacion::query()->firstOrFail();
        $this->assertNull($radicacion->usuario_id);
        $this->assertSame($operadora->id, $radicacion->operador_id);
        $this->assertSame($firma->id, $radicacion->firma_id);
        $this->assertSame(Radicacion::TIPO_INSOLVENCIA_PERSONA_NATURAL, $radicacion->tipo_proceso);
        $this->assertNull($radicacion->area);
        $this->assertSame('Persona Prueba', $radicacion->titular_nombre);
        $this->assertSame('1234567890', $radicacion->titular_cedula);
        $this->assertSame('persona@correo.com', $radicacion->titular_correo);
        $this->assertSame(5, $radicacion->etapas()->count());
        $this->assertSame(1, $radicacion->etapas()->whereNotNull('completada_en')->count());
        $this->assertSame(2, $radicacion->etapaActual()?->numero);

        Notification::assertSentOnDemandTimes(EnlaceFirmaNotification::class, 0);
        Notification::assertSentOnDemand(RadicacionConfirmacionNotification::class, function ($notification, $channels, $notifiable) {
            return $notifiable->routes['mail'] === 'persona@correo.com'
                && $notification->numeroRadicacion === Radicacion::query()->firstOrFail()->numero;
        });
    }

    public function test_con_confirmacion_desactivada_no_se_escribe_a_la_persona(): void
    {
        config(['radicacion.enviar_confirmacion_a_la_persona' => false]);
        $this->crearOperadora(1);

        $response = $this->postFirmado($this->payload());

        $response->assertStatus(201);
        Notification::assertSentOnDemandTimes(RadicacionConfirmacionNotification::class, 0);
    }

    public function test_idempotencia_envio_repetido_no_duplica(): void
    {
        $this->crearOperadora(1);
        $payload = $this->payload(['identificador_envio' => 'dup-1']);

        $r1 = $this->postFirmado($payload);
        $r2 = $this->postFirmado($payload);

        $r1->assertStatus(201);
        $r2->assertStatus(200);
        $this->assertDatabaseCount('radicaciones', 1);
        $this->assertSame($r1->json('radicacion.numero'), $r2->json('radicacion.numero'));
    }

    public function test_firma_igual_con_distinto_correo_es_la_misma_cuenta(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'identidad-1',
            'firma' => 'Firma Compartida',
            'correo' => 'primero@correo.com',
            'cedula' => '11111111',
        ]))->assertStatus(201);

        $firma = Firma::query()->where('nombre_normalizado', 'firma compartida')->firstOrFail();

        $this->postFirmado($this->payload([
            'identificador_envio' => 'identidad-2',
            'firma' => '  FIRMA   compartida ',
            'correo' => 'segundo@correo.com',
            'cedula' => '22222222',
        ]))->assertStatus(201);

        $this->assertSame(1, Firma::query()->count());
        $this->assertSame(0, User::query()->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))->count());
        $this->assertSame(2, Radicacion::query()->where('firma_id', $firma->id)->count());

        $radicaciones = Radicacion::query()->where('firma_id', $firma->id)->orderBy('id')->get();
        $this->assertSame('primero@correo.com', $radicaciones[0]->titular_correo);
        $this->assertSame('11111111', $radicaciones[0]->titular_cedula);
        $this->assertSame('segundo@correo.com', $radicaciones[1]->titular_correo);
        $this->assertSame('22222222', $radicaciones[1]->titular_cedula);
    }

    public function test_una_palabra_mas_crea_una_firma_y_cuenta_distintas(): void
    {
        $this->crearOperadora(1);
        $this->crearOperadora(2);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'palabra-1',
            'firma' => 'Firma Uno',
            'correo' => 'uno@correo.com',
            'cedula' => '11111111',
        ]))->assertStatus(201);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'palabra-2',
            'firma' => 'Firma Uno Dos',
            'correo' => 'dos@correo.com',
            'cedula' => '22222222',
        ]))->assertStatus(201);

        $this->assertSame(2, Firma::query()->count());
        $this->assertSame(0, User::query()->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))->count());

        $firmaUno = Firma::query()->where('nombre_normalizado', 'firma uno')->firstOrFail();
        $firmaDos = Firma::query()->where('nombre_normalizado', 'firma uno dos')->firstOrFail();
        $this->assertSame($firmaUno->id, Radicacion::query()->where('identificador_envio', 'palabra-1')->value('firma_id'));
        $this->assertSame($firmaDos->id, Radicacion::query()->where('identificador_envio', 'palabra-2')->value('firma_id'));
    }

    public function test_normalizacion_sin_tildes_mayusculas_y_espacios(): void
    {
        $operadora = $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'normalizado-1',
            'firma' => '  Juan   Pérez ',
            'correo' => 'juan@correo.com',
            'cedula' => '11111111',
        ]))->assertStatus(201);

        $firma = Firma::query()->firstOrFail();
        $this->assertSame('juan perez', $firma->nombre_normalizado);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'normalizado-2',
            'firma' => 'juan perez',
            'correo' => 'otro-juan@correo.com',
            'cedula' => '22222222',
        ]))->assertStatus(201);

        $this->assertSame(1, Firma::query()->count());
        $this->assertSame($operadora->id, Radicacion::query()->where('identificador_envio', 'normalizado-2')->value('operador_id'));
        $this->assertSame($firma->id, Radicacion::query()->where('identificador_envio', 'normalizado-2')->value('firma_id'));
    }

    public function test_radicacion_posterior_no_cambia_contrasena_ni_correo_de_acceso(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'acceso-1',
            'firma' => 'Firma Estable',
            'correo' => 'acceso@correo.com',
            'cedula' => '11111111',
        ]))->assertStatus(201);

        $firma = Firma::query()->firstOrFail();
        $usuario = User::factory()->sinCambioObligatorio()->create([
            'correo' => 'acceso@correo.com',
            'correo_acceso' => 'acceso@correo.com',
            'firma_id' => $firma->id,
            'rol_id' => $this->rolUsuario->id,
            'password' => Hash::make('ClaveEstable123'),
            'activo' => true,
        ]);

        Notification::fake();

        $this->postFirmado($this->payload([
            'identificador_envio' => 'acceso-2',
            'firma' => 'Firma Estable',
            'correo' => 'otro@correo.com',
            'cedula' => '22222222',
        ]))->assertStatus(201);

        $usuario->refresh();
        $this->assertTrue(Hash::check('ClaveEstable123', $usuario->password));
        $this->assertSame('acceso@correo.com', $usuario->correo_acceso);
        $this->assertSame($firma->id, $usuario->firma_id);

        Notification::assertSentOnDemandTimes(EnlaceFirmaNotification::class, 0);
        Notification::assertSentOnDemand(RadicacionConfirmacionNotification::class, function ($notification, $channels, $notifiable) {
            return $notifiable->routes['mail'] === 'otro@correo.com';
        });
    }

    public function test_recepcion_nunca_envia_enlaces_de_acceso(): void
    {
        $this->crearOperadora(1);

        Notification::fake();

        $this->postFirmado($this->payload([
            'identificador_envio' => 'reenvio-1',
            'firma' => 'Firma Sin Clave',
            'correo' => 'acceso@correo.com',
            'cedula' => '11111111',
        ]))->assertStatus(201);

        Notification::assertSentOnDemandTimes(EnlaceFirmaNotification::class, 0);
        Notification::assertSentOnDemand(RadicacionConfirmacionNotification::class, function ($notification, $channels, $notifiable) {
            return $notifiable->routes['mail'] === 'acceso@correo.com';
        });
    }

    public function test_correo_de_un_usuario_existente_no_se_vincula_a_la_radicacion(): void
    {
        $this->crearOperadora(1);
        $ajeno = User::factory()->sinCambioObligatorio()->create([
            'nombre' => 'Nombre Original',
            'correo' => 'persona@correo.com',
            'cedula' => '9999999999',
            'rol_id' => $this->rolUsuario->id,
            'password' => Hash::make('ClaveOriginal123'),
            'activo' => true,
        ]);

        $this->postFirmado($this->payload())->assertStatus(201);

        $ajeno->refresh();
        $this->assertNull($ajeno->firma_id);
        $this->assertTrue(Hash::check('ClaveOriginal123', $ajeno->password));
        $this->assertNull(Radicacion::query()->firstOrFail()->usuario_id);
    }

    public function test_indicador_misma_cedula_otra_firma_no_bloquea(): void
    {
        $this->crearOperadora(1);
        $this->crearOperadora(2);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'cedula-1',
            'firma' => 'Firma Primera',
            'correo' => 'primera@correo.com',
            'cedula' => '1234567890',
        ]))->assertStatus(201);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'cedula-2',
            'firma' => 'Firma Segunda',
            'correo' => 'segunda@correo.com',
            'cedula' => '1234567890',
        ]))->assertStatus(201);

        $segunda = Radicacion::query()->where('identificador_envio', 'cedula-2')->firstOrFail();
        $this->assertNotNull($segunda->revisar_misma_cedula_otra_firma);
        $this->assertNull($segunda->revisada_en);
        $this->assertSame('1234567890', $segunda->titular_cedula);
    }

    public function test_sin_indicador_cuando_la_cedula_es_de_la_misma_firma(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'misma-1',
            'firma' => 'Firma Misma',
            'correo' => 'uno@correo.com',
            'cedula' => '1234567890',
        ]))->assertStatus(201);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'misma-2',
            'firma' => 'Firma Misma',
            'correo' => 'dos@correo.com',
            'cedula' => '1234567890',
        ]))->assertStatus(201);

        $segunda = Radicacion::query()->where('identificador_envio', 'misma-2')->firstOrFail();
        $this->assertNull($segunda->revisar_misma_cedula_otra_firma);
    }

    public function test_conciliacion_extrajudicial_exige_area(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'sin-area',
            'tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL,
            'area' => null,
        ]))
            ->assertStatus(422)
            ->assertJsonPath('errores.area.0', 'El área es obligatoria para conciliación extrajudicial.');

        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_conciliacion_extrajudicial_guarda_el_area(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'con-area',
            'tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL,
            'area' => 'familia',
        ]))->assertStatus(201);

        $radicacion = Radicacion::query()->firstOrFail();
        $this->assertSame(Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL, $radicacion->tipo_proceso);
        $this->assertSame('familia', $radicacion->area);
    }

    public function test_insolvencia_ignora_y_guarda_el_area_en_nulo(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'insolvencia-1',
            'tipo_proceso' => Radicacion::TIPO_INSOLVENCIA_PERSONA_NO_NATURAL,
            'area' => 'penal',
        ]))->assertStatus(201);

        $radicacion = Radicacion::query()->firstOrFail();
        $this->assertSame(Radicacion::TIPO_INSOLVENCIA_PERSONA_NO_NATURAL, $radicacion->tipo_proceso);
        $this->assertNull($radicacion->area);
    }

    public function test_area_invalida_en_conciliacion_se_rechaza(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'area-invalida',
            'tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL,
            'area' => 'no_existe',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('errores.area.0', 'El área no es válida.');

        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_tipo_de_proceso_invalido_se_rechaza(): void
    {
        $this->crearOperadora(1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'tipo-invalido',
            'tipo_proceso' => 'no_existe',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('errores.tipo_proceso.0', 'El tipo de proceso no es válido.');

        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rotacion_global_entre_operadoras_activas_ordenadas(): void
    {
        $op1 = $this->crearOperadora(1);
        $op2 = $this->crearOperadora(2);
        $op3 = $this->crearOperadora(3);

        $asignadas = [];
        for ($i = 1; $i <= 4; $i++) {
            $this->postFirmado($this->payload([
                'identificador_envio' => "rot-{$i}",
                'correo' => "rot{$i}@correo.com",
                'firma' => "Firma nueva {$i}",
            ]))->assertStatus(201);

            $asignadas[] = Radicacion::query()
                ->where('identificador_envio', "rot-{$i}")
                ->value('operador_id');
        }

        $this->assertSame([$op1->id, $op2->id, $op3->id, $op1->id], $asignadas);
    }

    public function test_salta_operadoras_inactivas_en_la_rotacion(): void
    {
        $op1 = $this->crearOperadora(1);
        $this->crearOperadora(2, false);
        $op3 = $this->crearOperadora(3);

        $this->postFirmado($this->payload(['identificador_envio' => 'i1', 'correo' => 'u1@correo.com', 'firma' => 'Firma A']))
            ->assertStatus(201);
        $this->postFirmado($this->payload(['identificador_envio' => 'i2', 'correo' => 'u2@correo.com', 'firma' => 'Firma B']))
            ->assertStatus(201);

        $asignadas = Radicacion::query()->orderBy('id')->pluck('operador_id')->all();
        $this->assertSame([$op1->id, $op3->id], $asignadas);
    }

    public function test_firma_existente_va_siempre_a_su_operadora(): void
    {
        $op2 = $this->crearOperadora(2);
        $firma = $this->crearFirma('Firma Especial', $op2);

        $this->postFirmado($this->payload(['firma' => '  FIRMA   especial ']))
            ->assertStatus(201);

        $radicacion = Radicacion::query()->firstOrFail();
        $this->assertSame($op2->id, $radicacion->operador_id);
        $this->assertSame($firma->id, $radicacion->firma_id);
    }

    public function test_firma_desactivada_responde_503_y_no_crea_nada(): void
    {
        $op1 = $this->crearOperadora(1);
        $this->crearFirma('Firma apagada', $op1, false);

        $this->postFirmado($this->payload(['firma' => 'Firma apagada']))
            ->assertStatus(503);

        $this->assertDatabaseCount('radicaciones', 0);
        $this->assertDatabaseMissing('usuarios', ['correo' => 'persona@correo.com']);
    }

    public function test_firma_con_operadora_inactiva_responde_503(): void
    {
        $this->crearOperadora(1, true);
        $opInactiva = $this->crearOperadora(2, false);
        $this->crearFirma('Firma sin operadora', $opInactiva);

        $this->postFirmado($this->payload(['firma' => 'Firma sin operadora']))
            ->assertStatus(503);

        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_sin_operadoras_activas_responde_503_y_no_crea_nada(): void
    {
        $this->postFirmado($this->payload())->assertStatus(503);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_firma_rotativa_rota_en_cada_radicacion_y_sigue_rotativa(): void
    {
        $op1 = $this->crearOperadora(1);
        $op2 = $this->crearOperadora(2);
        $op3 = $this->crearOperadora(3);
        $firma = $this->crearFirmaRotativa('Firma Rotativa');

        $asignadas = [];
        for ($i = 1; $i <= 4; $i++) {
            $this->postFirmado($this->payload([
                'identificador_envio' => "rotativa-{$i}",
                'correo' => "rotativa{$i}@correo.com",
                'firma' => '  firma   ROTATIVA ',
            ]))->assertStatus(201);

            $asignadas[] = Radicacion::query()
                ->where('identificador_envio', "rotativa-{$i}")
                ->value('operador_id');
        }

        $this->assertSame([$op1->id, $op2->id, $op3->id, $op1->id], $asignadas);
        $this->assertNull($firma->fresh()->operador_id);
    }

    public function test_firma_nueva_queda_fija_al_primer_uso_por_defecto(): void
    {
        $op1 = $this->crearOperadora(1);
        $this->crearOperadora(2);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'nueva-1',
            'correo' => 'nueva1@correo.com',
            'firma' => 'Firma Nueva',
        ]))->assertStatus(201);

        $firma = Firma::query()->where('nombre_normalizado', 'firma nueva')->firstOrFail();
        $this->assertSame($op1->id, $firma->operador_id);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'nueva-2',
            'correo' => 'nueva2@correo.com',
            'firma' => 'firma nueva',
        ]))->assertStatus(201);

        $segunda = Radicacion::query()->where('identificador_envio', 'nueva-2')->firstOrFail();
        $this->assertSame($op1->id, $segunda->operador_id);
        $this->assertSame(1, Firma::query()->count());
    }

    public function test_firma_nueva_queda_rotativa_si_se_desactiva_la_fijacion(): void
    {
        config(['radicacion.fijar_firma_nueva_al_primer_uso' => false]);
        $op1 = $this->crearOperadora(1);
        $op2 = $this->crearOperadora(2);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'nueva-rot-1',
            'correo' => 'nueva-rot1@correo.com',
            'firma' => 'Firma Nueva Rotativa',
        ]))->assertStatus(201);

        $firma = Firma::query()->firstOrFail();
        $this->assertNull($firma->operador_id);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'nueva-rot-2',
            'correo' => 'nueva-rot2@correo.com',
            'firma' => 'Firma Nueva Rotativa',
        ]))->assertStatus(201);

        $this->assertSame(
            [$op1->id, $op2->id],
            Radicacion::query()->orderBy('id')->pluck('operador_id')->all()
        );
        $this->assertNull($firma->fresh()->operador_id);
    }

    public function test_contador_global_se_comparte_entre_firmas_rotativas_y_nuevas(): void
    {
        $op1 = $this->crearOperadora(1);
        $op2 = $this->crearOperadora(2);
        $op3 = $this->crearOperadora(3);
        $this->crearFirmaRotativa('Firma Rotativa');

        $envios = [
            ['firma' => 'Firma Rotativa', 'esperado' => $op1->id],
            ['firma' => 'Firma Nueva A', 'esperado' => $op2->id],
            ['firma' => 'Firma Rotativa', 'esperado' => $op3->id],
            ['firma' => 'Firma Nueva B', 'esperado' => $op1->id],
        ];

        foreach ($envios as $i => $envio) {
            $this->postFirmado($this->payload([
                'identificador_envio' => 'global-'.$i,
                'correo' => 'global'.$i.'@correo.com',
                'firma' => $envio['firma'],
            ]))->assertStatus(201);

            $this->assertSame(
                $envio['esperado'],
                Radicacion::query()->where('identificador_envio', 'global-'.$i)->value('operador_id')
            );
        }

        $this->assertSame($op2->id, Firma::query()->where('nombre_normalizado', 'firma nueva a')->value('operador_id'));
        $this->assertSame($op1->id, Firma::query()->where('nombre_normalizado', 'firma nueva b')->value('operador_id'));
    }

    public function test_reasignar_firma_solo_afecta_radicaciones_futuras(): void
    {
        $op1 = $this->crearOperadora(1);
        $op2 = $this->crearOperadora(2);
        $firma = $this->crearFirma('Firma Reasignable', $op1);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'futuras-1',
            'correo' => 'futuras1@correo.com',
            'firma' => 'Firma Reasignable',
        ]))->assertStatus(201);

        app(FirmaService::class)->actualizar($firma, 'Firma Reasignable', $op2->id);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'futuras-2',
            'correo' => 'futuras2@correo.com',
            'firma' => 'Firma Reasignable',
        ]))->assertStatus(201);

        $this->assertSame(
            $op1->id,
            Radicacion::query()->where('identificador_envio', 'futuras-1')->value('operador_id')
        );
        $this->assertSame(
            $op2->id,
            Radicacion::query()->where('identificador_envio', 'futuras-2')->value('operador_id')
        );
    }

    public function test_firma_fija_no_consume_la_rotacion_global(): void
    {
        $op1 = $this->crearOperadora(1);
        $op2 = $this->crearOperadora(2);
        $this->crearFirma('Firma Fija', $op2);
        $this->crearFirmaRotativa('Firma Rotativa');

        $this->postFirmado($this->payload([
            'identificador_envio' => 'fija-1',
            'correo' => 'fija1@correo.com',
            'firma' => 'Firma Fija',
        ]))->assertStatus(201);

        $this->postFirmado($this->payload([
            'identificador_envio' => 'rot-1',
            'correo' => 'rot1@correo.com',
            'firma' => 'Firma Rotativa',
        ]))->assertStatus(201);

        $this->assertSame(
            $op2->id,
            Radicacion::query()->where('identificador_envio', 'fija-1')->value('operador_id')
        );
        $this->assertSame(
            $op1->id,
            Radicacion::query()->where('identificador_envio', 'rot-1')->value('operador_id')
        );
    }

    public function test_form_request_valida_campos_con_mensajes_en_espanol(): void
    {
        $payload = $this->payload([
            'identificador_envio' => 'datos-invalidos',
            'nombre' => '',
            'correo' => 'correo-no-valido',
            'cedula' => '12',
            'firma' => '',
            'tipo_proceso' => 'tipo_no_valido',
        ]);

        $response = $this->postFirmado($payload);

        $response->assertStatus(422);
        $response->assertJsonPath('mensaje', 'Los datos enviados no son válidos.');
        $response->assertJsonPath('errores.cedula.0', 'La cédula del titular no es válida.');
        $response->assertJsonPath('errores.correo.0', 'El correo del titular no es válido.');
        $response->assertJsonPath('errores.nombre.0', 'El nombre del titular es obligatorio.');
        $response->assertJsonPath('errores.firma.0', 'La firma es obligatoria.');
        $response->assertJsonPath('errores.tipo_proceso.0', 'El tipo de proceso no es válido.');
        $this->assertDatabaseCount('radicaciones', 0);
    }
}
