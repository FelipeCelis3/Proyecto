<?php

namespace Tests\Feature\GestionRadicaciones;

use App\Models\Firma;
use App\Models\Modulo;
use App\Models\Pago;
use App\Models\Radicacion;
use App\Models\RegistroActividad;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use App\Services\RadicacionProcesoService;
use Database\Seeders\ModuloPermisoSeeder;
use Database\Seeders\PermisosGestionRadicacionesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GestionRadicacionesTest extends TestCase
{
    use RefreshDatabase;

    protected User $programador;
    protected User $administrador;
    protected User $operador;
    protected User $usuario;
    protected User $operadoraA;
    protected User $operadoraB;
    protected Firma $firmaA;
    protected Firma $firmaB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['Administrador', 'administrador'], ['Programador', 'programador'], ['Operador', 'operador'], ['Usuario', 'usuario']] as [$nombre, $slug]) {
            Role::query()->create(['nombre' => $nombre, 'slug' => $slug]);
        }

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            [
                'slug' => 'gestion_radicaciones',
                'nombre' => 'Gestión de radicaciones',
                'activo' => true,
                'acciones' => ['ver', 'crear', 'editar'],
            ],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);
        $this->seed(PermisosGestionRadicacionesSeeder::class);

        $moduloRadicaciones = Modulo::query()->where('slug', 'radicaciones')->firstOrFail();
        $permisoVerRadicaciones = $moduloRadicaciones->permisos()->where('accion', 'ver')->firstOrFail();
        Role::query()->where('slug', 'usuario')->firstOrFail()
            ->permisos()->syncWithoutDetaching([$permisoVerRadicaciones->id]);

        $this->programador = $this->crearUsuario('programador', 'prog@gestion.prueba', '9000000001');
        $this->administrador = $this->crearUsuario('administrador', 'admin@gestion.prueba', '9000000002');
        $this->operador = $this->crearUsuario('operador', 'op@gestion.prueba', '9000000003');
        $this->usuario = $this->crearUsuario('usuario', 'persona@gestion.prueba', '9000000004');

        $this->operadoraA = $this->crearOperadora('a', 1);
        $this->operadoraB = $this->crearOperadora('b', 2);
        $this->firmaA = $this->crearFirma('Firma A', $this->operadoraA);
        $this->firmaB = $this->crearFirma('Firma B', $this->operadoraB);
    }

    protected function crearUsuario(string $slug, string $correo, string $cedula, bool $activo = true): User
    {
        $rol = Role::query()->where('slug', $slug)->firstOrFail();
        $usuario = User::factory()->sinCambioObligatorio()->create([
            'nombre' => ucfirst($slug).' Prueba',
            'correo' => $correo,
            'cedula' => $cedula,
            'rol_id' => $rol->id,
            'activo' => $activo,
            'password' => Hash::make('Temporal123'),
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($usuario);

        return $usuario;
    }

    protected function crearOperadora(string $sufijo, int $orden): User
    {
        $rol = Role::query()->where('slug', 'operador')->firstOrFail();

        return $this->crearUsuarioConRol($rol, "operadora{$sufijo}@gestion.prueba", [
            'cedula' => '200000000'.$orden,
            'orden' => $orden,
        ]);
    }

    protected function crearUsuarioConRol(Role $rol, string $correo, array $extra = []): User
    {
        $usuario = User::factory()->sinCambioObligatorio()->create(array_merge([
            'nombre' => 'Usuario '.ucfirst($rol->slug),
            'correo' => $correo,
            'rol_id' => $rol->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
        ], $extra));
        app(PermisosService::class)->copiarPermisosDeRol($usuario);

        return $usuario;
    }

    protected function crearFirma(string $nombre, User $operador): Firma
    {
        return Firma::query()->create([
            'nombre' => $nombre,
            'nombre_normalizado' => app(FirmaService::class)->normalizar($nombre),
            'operador_id' => $operador->id,
            'activa' => true,
        ]);
    }

    protected function crearRadicacion(
        string $numero,
        User $titular,
        ?Firma $firma = null,
        ?float $valorTotal = 1000000,
        float $pagado = 0,
        bool $finalizada = false,
        int $etapasCompletadas = 1,
    ): Radicacion {
        $firma ??= $this->firmaA;

        $radicacion = Radicacion::query()->create([
            'numero' => $numero,
            'usuario_id' => $titular->id,
            'operador_id' => $firma->operador_id,
            'firma_id' => $firma->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'titular_nombre' => $titular->nombre,
            'titular_cedula' => $titular->cedula,
            'titular_correo' => $titular->correo,
            'valor_total' => $valorTotal,
            'total_pagado' => 0,
            'datos_formulario' => ['correo' => $titular->correo, 'cedula' => $titular->cedula],
            'identificador_envio' => 'ini-'.$numero,
        ]);

        $proceso = app(RadicacionProcesoService::class);
        $proceso->inicializar($radicacion);

        $objetivo = $finalizada ? 5 : max(1, min(5, $etapasCompletadas));
        // En la aplicación las etapas 2-5 solo se completan al subir su PDF.
        // Para las pruebas se marcan directamente como completadas.
        for ($i = 2; $i <= $objetivo; $i++) {
            $radicacion->etapas()->where('numero', $i)->update(['completada_en' => now()]);
        }
        $proceso->sincronizarEstado($radicacion);

        if ($pagado > 0) {
            Pago::query()->create([
                'radicacion_id' => $radicacion->id,
                'monto' => $pagado,
                'tipo' => Pago::TIPO_PAGO,
                'fecha' => now()->toDateString(),
                'nota' => 'Pago inicial de prueba.',
                'registrado_por' => $this->administrador->id,
            ]);
        }

        return $radicacion->refresh();
    }

    protected function registrarMovimiento(Radicacion $radicacion, array $datos)
    {
        return $this->actingAs($this->administrador)->post(
            route('gestion_radicaciones.movimientos', $radicacion),
            array_merge([
                'tipo' => Pago::TIPO_PAGO,
                'monto' => 100000,
                'fecha' => now()->toDateString(),
                'token_envio' => bin2hex(random_bytes(16)),
            ], $datos)
        );
    }

    public function test_programador_y_administrador_ven_todas_las_radicaciones(): void
    {
        $titularA = $this->crearUsuario('usuario', 'titular-a@gestion.prueba', '9100000001');
        $titularB = $this->crearUsuario('usuario', 'titular-b@gestion.prueba', '9100000002');
        $primera = $this->crearRadicacion('RAD-2026-500001', $titularA, $this->firmaA);
        $segunda = $this->crearRadicacion('RAD-2026-500002', $titularB, $this->firmaB);

        foreach ([$this->programador, $this->administrador] as $actor) {
            $respuesta = $this->actingAs($actor)->get(route('gestion_radicaciones.index'));
            $respuesta->assertOk();
            $respuesta->assertViewHas('radicaciones', fn ($lista) => $lista->count() === 2);
            $respuesta->assertSee($primera->numero);
            $respuesta->assertSee($segunda->numero);
        }
    }

    public function test_operador_y_usuario_reciben_403_en_lista_y_detalle(): void
    {
        $titular = $this->crearUsuario('usuario', 'titular-c@gestion.prueba', '9100000003');
        $radicacion = $this->crearRadicacion('RAD-2026-500003', $titular);

        foreach ([$this->operador, $this->usuario] as $actor) {
            $this->actingAs($actor)->get(route('gestion_radicaciones.index'))->assertStatus(403);
            $this->actingAs($actor)->get(route('gestion_radicaciones.show', $radicacion))->assertStatus(403);
        }
    }

    public function test_filtros_buscador_contadores_y_orden(): void
    {
        $titular = $this->crearUsuario('usuario', 'buscar@gestion.prueba', '9200000001');
        $otro = $this->crearUsuario('usuario', 'otro@gestion.prueba', '9200000002');
        $primera = $this->crearRadicacion('RAD-2026-500004', $titular, $this->firmaA, 1000000, 200000, false, 1);
        $finalizada = $this->crearRadicacion('RAD-2026-500005', $otro, $this->firmaB, 1000000, 1000000, true);
        $sinValor = $this->crearRadicacion('RAD-2026-500006', $otro, $this->firmaB, null, 0, false, 2);

        $respuesta = $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index'));
        $respuesta->assertViewHas('contadores', [
            'total' => 3,
            'en_proceso' => 2,
            'finalizadas' => 1,
            'con_saldo_pendiente' => 1,
            'por_revisar' => 0,
            'sin_asignar' => 0,
        ]);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['q' => '9200000002']))
            ->assertSee($finalizada->numero)->assertSee($sinValor->numero)->assertDontSee($primera->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['q' => 'Firma A']))
            ->assertSee($primera->numero)->assertDontSee($finalizada->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['estado_pago' => 'pendiente']))
            ->assertSee($primera->numero)->assertDontSee($sinValor->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['estado_pago' => 'definir']))
            ->assertSee($sinValor->numero)->assertDontSee($primera->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['estado' => 'finalizado']))
            ->assertSee($finalizada->numero)->assertDontSee($primera->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['firma_id' => $this->firmaB->id]))
            ->assertSee($finalizada->numero)->assertSee($sinValor->numero)->assertDontSee($primera->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['etapa' => '2']))
            ->assertSee($primera->numero)->assertDontSee($finalizada->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['etapa' => '3']))
            ->assertSee($sinValor->numero)->assertDontSee($primera->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['etapa' => 'finalizado']))
            ->assertSee($finalizada->numero)->assertDontSee($primera->numero);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', [
            'asesor_id' => $this->administrador->id,
            'tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL,
        ]))->assertViewHas('filtros', fn ($f) => $f['asesor_id'] === $this->administrador->id);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.index', ['orden' => 'saldo']))
            ->assertViewHas('filtros', fn ($f) => $f['orden'] === 'saldo');
    }

    public function test_detalle_muestra_linea_de_tiempo_firma_y_deuda(): void
    {
        $titular = $this->crearUsuario('usuario', 'detalle@gestion.prueba', '9300000001');
        $radicacion = $this->crearRadicacion('RAD-2026-500099', $titular, $this->firmaA, 1000000, 200000, false, 2);

        $respuesta = $this->actingAs($this->administrador)->get(route('gestion_radicaciones.show', $radicacion));

        $respuesta->assertOk();
        $respuesta->assertSee('Etapas de la radicacion');
        $respuesta->assertSee('Radicación recibida');
        $respuesta->assertSee('Designación por parte del Centro de Conciliación');
        $respuesta->assertSee('Aceptación del cargo por parte del operador');
        $respuesta->assertSee('Auto admisorio');
        $respuesta->assertSee('Firma A');
        $respuesta->assertSee($titular->cedula);
        $respuesta->assertViewHas('deudaTotal', 800000.0);
    }

    public function test_edicion_de_valor_tipo_y_asesor_registra_actividad(): void
    {
        $titular = $this->crearUsuario('usuario', 'editar@gestion.prueba', '9300000002');
        $radicacion = $this->crearRadicacion('RAD-2026-500007', $titular, $this->firmaA, 1000000, 400000);

        $this->actingAs($this->administrador)->put(route('gestion_radicaciones.update', $radicacion), [
            'valor_total' => 1200000,
            'tipo_proceso' => Radicacion::TIPO_INSOLVENCIA_PERSONA_NATURAL,
            'asesor_id' => $this->administrador->id,
        ])->assertSessionHasNoErrors();

        $radicacion->refresh();
        $this->assertEquals(1200000, $radicacion->valor_total);
        $this->assertSame(Radicacion::TIPO_INSOLVENCIA_PERSONA_NATURAL, $radicacion->tipo_proceso);
        $this->assertSame($this->administrador->id, $radicacion->asesor_id);
        $this->assertSame(3, $radicacion->cambios()->count());
        $this->assertSame(3, RegistroActividad::query()->where('accion', 'radicacion.cambio')->count());
    }

    public function test_no_bajar_valor_total_por_debajo_de_lo_pagado(): void
    {
        $titular = $this->crearUsuario('usuario', 'valor@gestion.prueba', '9300000003');
        $radicacion = $this->crearRadicacion('RAD-2026-500008', $titular, $this->firmaA, 1000000, 400000);

        $this->actingAs($this->administrador)->put(route('gestion_radicaciones.update', $radicacion), [
            'valor_total' => 300000,
        ])->assertSessionHasErrors('valor_total');

        $this->assertEquals(1000000, $radicacion->fresh()->valor_total);
    }

    public function test_asesor_solo_puede_ser_administrador_activo(): void
    {
        $titular = $this->crearUsuario('usuario', 'asesor@gestion.prueba', '9300000004');
        $radicacion = $this->crearRadicacion('RAD-2026-500009', $titular);
        $inactivo = $this->crearUsuario('administrador', 'admin-inactivo@gestion.prueba', '9300000005', false);

        $this->actingAs($this->administrador)->put(route('gestion_radicaciones.update', $radicacion), [
            'asesor_id' => $inactivo->id,
        ])->assertSessionHasErrors('asesor_id');

        $this->actingAs($this->administrador)->put(route('gestion_radicaciones.update', $radicacion), [
            'asesor_id' => $this->operador->id,
        ])->assertSessionHasErrors('asesor_id');
    }

    public function test_sin_permiso_crear_o_editar_el_servidor_rechaza(): void
    {
        $titular = $this->crearUsuario('usuario', 'permisos@gestion.prueba', '9300000006');
        $radicacion = $this->crearRadicacion('RAD-2026-500010', $titular);
        $soloVer = $this->crearUsuario('administrador', 'admin-solo-ver@gestion.prueba', '9300000007');
        $permisoVer = Modulo::query()->where('slug', 'gestion_radicaciones')
            ->firstOrFail()->permisos()->where('accion', 'ver')->firstOrFail();
        app(PermisosService::class)->sincronizarPermisosUsuario($soloVer, [$permisoVer->id]);

        $this->actingAs($soloVer)->put(route('gestion_radicaciones.update', $radicacion), [
            'valor_total' => 2000000,
        ])->assertStatus(403);

        $this->actingAs($soloVer)->post(route('gestion_radicaciones.movimientos', $radicacion), [
            'tipo' => Pago::TIPO_PAGO,
            'monto' => 100000,
            'fecha' => now()->toDateString(),
            'token_envio' => bin2hex(random_bytes(16)),
        ])->assertStatus(403);

        $this->assertEquals(1000000, $radicacion->fresh()->valor_total);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_pago_valido_parcial_no_finaliza(): void
    {
        $titular = $this->crearUsuario('usuario', 'pago@gestion.prueba', '9300000008');
        $radicacion = $this->crearRadicacion('RAD-2026-500011', $titular, $this->firmaA, 1000000, 0, false, 1);

        $this->registrarMovimiento($radicacion, ['monto' => 400000])->assertSessionHasNoErrors();

        $this->assertEquals(400000, $radicacion->fresh()->total_pagado);
        $this->assertSame(Radicacion::ESTADO_EN_PROCESO, $radicacion->fresh()->estado);
        $this->assertDatabaseCount('pagos', 1);
    }

    public function test_pago_sin_valor_total_definido_se_rechaza(): void
    {
        $titular = $this->crearUsuario('usuario', 'sin-valor@gestion.prueba', '9300000009');
        $radicacion = $this->crearRadicacion('RAD-2026-500012', $titular, $this->firmaA, null);

        $this->registrarMovimiento($radicacion, ['monto' => 100000])
            ->assertSessionHasErrors('monto');

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_pago_mayor_al_saldo_se_rechaza(): void
    {
        $titular = $this->crearUsuario('usuario', 'saldo@gestion.prueba', '9300000010');
        $radicacion = $this->crearRadicacion('RAD-2026-500013', $titular, $this->firmaA, 100000);

        $this->registrarMovimiento($radicacion, ['monto' => 100001])
            ->assertSessionHasErrors('monto');

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_pagar_todo_no_finaliza_ni_bloquea(): void
    {
        $titular = $this->crearUsuario('usuario', 'finaliza@gestion.prueba', '9300000011');
        $radicacion = $this->crearRadicacion('RAD-2026-500014', $titular, $this->firmaA, 100000, 40000, false, 1);

        $this->registrarMovimiento($radicacion, ['monto' => 60000])->assertSessionHasNoErrors();

        $radicacion->refresh();
        $this->assertSame(100000.0, (float) $radicacion->total_pagado);
        $this->assertEquals(0.0, $radicacion->saldo());
        $this->assertSame(Radicacion::ESTADO_EN_PROCESO, $radicacion->estado);
        $this->assertSame(0, RegistroActividad::query()->where('accion', 'sistema.radicacion_finalizada')->count());

        // Con el saldo en cero el proceso sigue abierto: se puede editar el valor.
        $this->actingAs($this->administrador)->put(route('gestion_radicaciones.update', $radicacion), [
            'valor_total' => 200000,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(200000, $radicacion->fresh()->valor_total);
    }

    public function test_ajuste_requiere_nota_y_no_deja_total_negativo_ni_mayor_al_valor(): void
    {
        $titular = $this->crearUsuario('usuario', 'ajuste@gestion.prueba', '9300000012');
        $radicacion = $this->crearRadicacion('RAD-2026-500015', $titular, $this->firmaA, 1000000, 400000);

        $this->registrarMovimiento($radicacion, [
            'tipo' => Pago::TIPO_AJUSTE,
            'monto' => -100000,
            'nota' => '',
        ])->assertSessionHasErrors('nota');

        $this->registrarMovimiento($radicacion, [
            'tipo' => Pago::TIPO_AJUSTE,
            'monto' => -500000,
            'nota' => 'Corrección de error.',
        ])->assertSessionHasErrors('monto');

        $this->registrarMovimiento($radicacion, [
            'tipo' => Pago::TIPO_AJUSTE,
            'monto' => 700000,
            'nota' => 'Corrección de error.',
        ])->assertSessionHasErrors('monto');

        $this->registrarMovimiento($radicacion, [
            'tipo' => Pago::TIPO_AJUSTE,
            'monto' => -100000,
            'nota' => 'Corrección de error.',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(300000, $radicacion->fresh()->total_pagado);
    }

    public function test_doble_envio_no_duplica_movimiento(): void
    {
        $titular = $this->crearUsuario('usuario', 'doble@gestion.prueba', '9300000013');
        $radicacion = $this->crearRadicacion('RAD-2026-500016', $titular, $this->firmaA, 1000000);
        $token = bin2hex(random_bytes(16));

        $this->registrarMovimiento($radicacion, ['monto' => 100000, 'token_envio' => $token])->assertSessionHasNoErrors();
        $this->registrarMovimiento($radicacion, ['monto' => 100000, 'token_envio' => $token])->assertSessionHasNoErrors();

        $this->assertSame(1, Pago::query()->where('token_envio', $token)->count());
        $this->assertEquals(100000, $radicacion->fresh()->total_pagado);
    }

    public function test_pagos_simultaneos_no_pasan_del_saldo(): void
    {
        $titular = $this->crearUsuario('usuario', 'concurrencia@gestion.prueba', '9300000014');
        $radicacion = $this->crearRadicacion('RAD-2026-500017', $titular, $this->firmaA, 100000);

        $inyectado = false;
        DB::listen(function ($query) use (&$inyectado, $radicacion) {
            if ($inyectado || ! str_contains($query->sql, 'for update') || ! str_contains($query->sql, 'usuarios')) {
                return;
            }

            // Simula que otra petición consumió el saldo mientras esperaba el bloqueo.
            $inyectado = true;
            DB::table('pagos')->insert([
                'radicacion_id' => $radicacion->id,
                'monto' => 100000,
                'tipo' => Pago::TIPO_PAGO,
                'fecha' => now()->toDateString(),
                'registrado_por' => $this->administrador->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('radicaciones')->where('id', $radicacion->id)->update(['total_pagado' => 100000]);
        });

        $this->registrarMovimiento($radicacion, ['monto' => 100000])
            ->assertSessionHasErrors(['monto' => 'El monto supera el saldo pendiente de la radicación.']);

        $this->assertTrue($inyectado);
        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_proceso_finalizado_permite_seguir_registrando_pagos_y_ajustes(): void
    {
        $titular = $this->crearUsuario('usuario', 'proceso-final@gestion.prueba', '9300000015');
        $radicacion = $this->crearRadicacion('RAD-2026-500018', $titular, $this->firmaA, 1000000, 0, true);

        $this->assertTrue($radicacion->estaFinalizada());

        $this->registrarMovimiento($radicacion, ['monto' => 100000])->assertSessionHasNoErrors();

        $radicacion->refresh();
        $this->assertEquals(100000, $radicacion->total_pagado);
        $this->assertTrue($radicacion->estaFinalizada());

        $this->actingAs($this->administrador)->put(route('gestion_radicaciones.update', $radicacion), [
            'valor_total' => 2000000,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(2000000, $radicacion->fresh()->valor_total);
        $this->assertDatabaseCount('pagos', 1);
    }

    public function test_deuda_total_acumulada_suma_saldos_y_advierte_valor_por_definir(): void
    {
        $titular = $this->crearUsuario('usuario', 'deuda@gestion.prueba', '9300000016');
        $primera = $this->crearRadicacion('RAD-2026-500020', $titular, $this->firmaA, 1000000, 200000);
        $this->crearRadicacion('RAD-2026-500021', $titular, $this->firmaB, 1000000, 300000);
        $this->crearRadicacion('RAD-2026-500022', $titular, $this->firmaB, null);

        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.show', $primera))
            ->assertOk()
            ->assertViewHas('deudaTotal', 1500000.0)
            ->assertViewHas('conValorPorDefinir', true);
    }

    public function test_pantalla_usuario_muestra_varias_radicaciones_y_selecciona_la_mas_reciente_en_proceso(): void
    {
        $titular = $this->crearUsuario('usuario', 'pantalla@gestion.prueba', '9300000017');
        $titular->forceFill(['firma_id' => $this->firmaA->id])->save();
        $antigua = $this->crearRadicacion('RAD-2026-500023', $titular, $this->firmaA, 1000000, 1000000, true);
        $enProceso = $this->crearRadicacion('RAD-2026-500024', $titular, $this->firmaA, 1000000, 100000, false, 1);
        $masReciente = $this->crearRadicacion('RAD-2026-500025', $titular, $this->firmaA, 1000000, 200000, false, 2);
        $otraFirma = $this->crearRadicacion('RAD-2026-500026', $titular, $this->firmaB, 1000000, 0, false, 1);

        $respuesta = $this->actingAs($titular)->get('/radicaciones');
        $respuesta->assertOk();
        $respuesta->assertViewHas('historial', fn ($historial) => $historial->total() === 3);
        $respuesta->assertSee($masReciente->numero);
        $respuesta->assertDontSee($antigua->numero);
        $respuesta->assertDontSee($enProceso->numero);
        $respuesta->assertDontSee($otraFirma->numero);
        $respuesta->assertViewHas('seleccionada', fn ($seleccionada) => (int) $seleccionada->id === (int) $masReciente->id);
        $respuesta->assertViewHas('deudaTotal', 1700000.0);
        $respuesta->assertDontSee('Puedes iniciar otra radicación.');
        $respuesta->assertDontSee('No puedes iniciar otra radicación');
    }

    public function test_no_existen_rutas_para_editar_ni_borrar_pagos(): void
    {
        $titular = $this->crearUsuario('usuario', 'pagos-inmutables@gestion.prueba', '9300000018');
        $radicacion = $this->crearRadicacion('RAD-2026-500026', $titular, $this->firmaA, 1000000);
        $pago = Pago::query()->create([
            'radicacion_id' => $radicacion->id,
            'monto' => 100000,
            'tipo' => Pago::TIPO_PAGO,
            'fecha' => now()->toDateString(),
            'registrado_por' => $this->administrador->id,
        ]);

        $this->assertFalse(Route::has('gestion_radicaciones.pagos.update'));
        $this->assertFalse(Route::has('gestion_radicaciones.pagos.destroy'));

        $url = route('gestion_radicaciones.show', $radicacion).'/movimientos/'.$pago->id;
        $this->actingAs($this->programador)->put($url)->assertStatus(404);
        $this->actingAs($this->programador)->delete($url)->assertStatus(404);
    }

    public function test_revisar_requiere_nota_y_registra_actividad(): void
    {
        $titular = $this->crearUsuario('usuario', 'revisar@gestion.prueba', '9300000019');
        $radicacion = $this->crearRadicacion('RAD-2026-500027', $titular);
        $radicacion->update([
            'revisar_misma_cedula_otra_firma' => 'La cédula ya aparece en radicaciones de otra firma.',
        ]);

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.revisar', $radicacion), ['nota' => ''])
            ->assertSessionHasErrors('nota');

        $this->assertNull($radicacion->fresh()->revisada_en);

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.revisar', $radicacion), ['nota' => 'Documentos verificados.'])
            ->assertSessionHasNoErrors();

        $radicacion->refresh();
        $this->assertNotNull($radicacion->revisada_en);
        $this->assertSame($this->administrador->id, $radicacion->revisada_por_id);
        $this->assertSame('Documentos verificados.', $radicacion->revisada_nota);
        $this->assertSame(1, RegistroActividad::query()->where('accion', 'radicacion.revisada')->count());

        // No se puede marcar dos veces.
        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.revisar', $radicacion), ['nota' => 'Otra vez'])
            ->assertSessionHasErrors('nota');
    }

    public function test_lista_muestra_insignia_y_filtro_de_revision(): void
    {
        $titular = $this->crearUsuario('usuario', 'insignia@gestion.prueba', '9300000020');
        $pendiente = $this->crearRadicacion('RAD-2026-500028', $titular);
        $pendiente->update(['revisar_misma_cedula_otra_firma' => 'La cédula ya aparece en radicaciones de otra firma.']);
        $revisada = $this->crearRadicacion('RAD-2026-500029', $titular);
        $revisada->update([
            'revisar_misma_cedula_otra_firma' => 'La cédula ya aparece en radicaciones de otra firma.',
            'revisada_en' => now(),
            'revisada_por_id' => $this->administrador->id,
            'revisada_nota' => 'Revisada.',
        ]);
        $sinIndicador = $this->crearRadicacion('RAD-2026-500030', $titular);

        $this->actingAs($this->administrador)
            ->get(route('gestion_radicaciones.index', ['revisar' => '1']))
            ->assertSee($pendiente->numero)
            ->assertDontSee($revisada->numero)
            ->assertDontSee($sinIndicador->numero);

        $this->actingAs($this->administrador)
            ->get(route('gestion_radicaciones.index', ['revisar' => '0']))
            ->assertSee($revisada->numero)
            ->assertSee($sinIndicador->numero)
            ->assertDontSee($pendiente->numero);
    }
}
