<?php

namespace Tests\Feature\Radicaciones;

use App\Models\EtapaDocumento;
use App\Models\Pago;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use App\Services\PermisosService;
use App\Services\RadicacionProcesoService;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PantallaRadicacionesTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolUsuario;
    protected Role $rolOperador;
    protected Role $rolAdministrador;
    protected Role $rolProgramador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
        ]]);
        $this->seed(ModuloPermisoSeeder::class);
    }

    protected function usuarioConPermisoRadicaciones(array $attrs = []): User
    {
        $u = User::factory()->sinCambioObligatorio()->create(array_merge([
            'rol_id' => $this->rolUsuario->id,
            'password' => Hash::make('Temporal123'),
            'activo' => true,
        ], $attrs));
        if (! isset($attrs['firma_id'])) {
            $firma = \App\Models\Firma::query()->create([
                'nombre' => 'Firma '.$u->id.' '.uniqid(),
                'nombre_normalizado' => 'firma '.$u->id.' '.uniqid(),
                'operador_id' => null,
                'activa' => true,
            ]);
            $u->forceFill(['firma_id' => $firma->id])->save();
        }
        app(PermisosService::class)->copiarPermisosDeRol($u);
        $mod = \App\Models\Modulo::where('slug', 'radicaciones')->first();
        $perm = $mod->permisos()->where('accion', 'ver')->first();
        $u->permisos()->syncWithoutDetaching([$perm->id]);
        $u->limpiarCachePermisos();

        return $u;
    }

    protected function crearOperador(): User
    {
        return User::factory()->sinCambioObligatorio()->create([
            'rol_id' => $this->rolOperador->id,
            'activo' => true,
            'orden' => 1,
            'cedula' => '2000000001',
        ]);
    }

    protected function crearRadicacion(User $usuario, User $operador, array $attrs = []): Radicacion
    {
        $radicacion = Radicacion::query()->create(array_merge([
            'numero' => 'RAD-2026-'.str_pad((string) (Radicacion::query()->count() + 1), 6, '0', STR_PAD_LEFT),
            'usuario_id' => $usuario->id,
            'firma_id' => $usuario->firma_id,
            'operador_id' => $operador->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'datos_formulario' => ['nombre' => $usuario->nombre, 'correo' => $usuario->correo],
            'identificador_envio' => 'id-'.uniqid(),
        ], $attrs));

        app(RadicacionProcesoService::class)->inicializar($radicacion);

        return $radicacion;
    }

    public function test_usuario_sin_permiso_recibe_403(): void
    {
        $operador = $this->crearOperador();

        $this->actingAs($operador)->get(route('radicaciones.index'))->assertForbidden();
    }

    public function test_usuario_no_puede_ver_radicacion_de_otro(): void
    {
        $operador = $this->crearOperador();
        $u1 = $this->usuarioConPermisoRadicaciones(['correo' => 'u1@c.com', 'cedula' => '1000000001']);
        $u2 = $this->usuarioConPermisoRadicaciones(['correo' => 'u2@c.com', 'cedula' => '1000000002']);
        $r1 = $this->crearRadicacion($u1, $operador, ['identificador_envio' => 'x1']);

        $this->actingAs($u2)->get(route('radicaciones.show', $r1))->assertForbidden();
    }

    public function test_historial_paginado_y_ordenado(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'hist@c.com', 'cedula' => '1000000003']);

        for ($i = 1; $i <= 12; $i++) {
            $this->crearRadicacion($usuario, $operador, [
                'numero' => 'RAD-2026-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'estado' => Radicacion::ESTADO_FINALIZADO,
                'identificador_envio' => 'h'.$i,
                'created_at' => now()->subMinutes(20 - $i),
            ]);
        }

        $resp = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertViewHas('historial', fn ($p) => $p->count() === 10);

        $resp2 = $this->actingAs($usuario)->get(route('radicaciones.index', ['page' => 2]));
        $resp2->assertOk();
        $resp2->assertViewHas('historial', fn ($p) => $p->count() === 2);
    }

    public function test_usuario_ve_solo_sus_radicaciones(): void
    {
        $operador = $this->crearOperador();
        $u1 = $this->usuarioConPermisoRadicaciones(['correo' => 'solo1@c.com', 'cedula' => '1000000004']);
        $u2 = $this->usuarioConPermisoRadicaciones(['correo' => 'solo2@c.com', 'cedula' => '1000000005']);
        $this->crearRadicacion($u1, $operador, ['numero' => 'RAD-2026-000101', 'identificador_envio' => 's1']);
        $this->crearRadicacion($u2, $operador, ['numero' => 'RAD-2026-000102', 'identificador_envio' => 's2']);

        $resp = $this->actingAs($u1)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertSee('RAD-2026-000101');
        $resp->assertDontSee('RAD-2026-000102');
    }

    public function test_linea_de_tiempo_real_sin_fechas_para_el_titular(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'linea@c.com', 'cedula' => '1000000006']);
        $radicacion = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000201']);

        $radicacion->etapas()->where('numero', 2)->update(['completada_en' => now()]);
        app(RadicacionProcesoService::class)->sincronizarEstado($radicacion);

        $resp = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertSee('Radicación recibida');
        $resp->assertSee('Designación por parte del Centro de Conciliación');
        $resp->assertSee('Aceptación del cargo por parte del operador');
        $resp->assertSee('Auto admisorio');
        $resp->assertSee('En curso');
        $resp->assertDontSee('Completada el');
    }

    public function test_fecha_y_hora_en_etapas_2_a_5_y_no_en_etapa_1(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'fechas@c.com', 'cedula' => '1000000010']);
        $radicacion = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000401']);

        $radicacion->etapas()->where('numero', 1)->update([
            'completada_en' => Carbon::parse('2025-01-01 09:00:00', 'America/Bogota'),
        ]);
        $radicacion->etapas()->where('numero', 2)->update([
            'completada_en' => Carbon::parse('2026-12-09 15:45:00', 'America/Bogota'),
        ]);
        app(RadicacionProcesoService::class)->sincronizarEstado($radicacion);

        $resp = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertSee('09/12/2026 3:45 p. m.');
        $resp->assertDontSee('01/01/2025');
    }

    public function test_usuario_no_ve_la_fecha_de_radicacion(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'sinfecha@c.com', 'cedula' => '1000000011']);
        $this->crearRadicacion($usuario, $operador, [
            'numero' => 'RAD-2026-000402',
            'created_at' => Carbon::parse('2025-11-05 10:00:00', 'America/Bogota'),
        ]);

        $resp = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertDontSee('05/11/2025');
        $resp->assertDontSee('2025-11-05');
    }

    public function test_historial_se_muestra_del_mas_reciente_al_mas_antiguo(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'orden@c.com', 'cedula' => '1000000012']);
        $antigua = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000403']);
        $reciente = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000404']);

        $resp = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertViewHas('historial', fn ($pagina) => (int) $pagina->first()->id === (int) $reciente->id);
        $this->assertLessThan($reciente->id, $antigua->id);
    }

    public function test_enlace_mira_aca_tu_proceso_solo_aparece_con_etapa_5_completa(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'enlace@c.com', 'cedula' => '1000000013']);
        $radicacion = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000405']);

        $this->actingAs($usuario)->get(route('radicaciones.index'))
            ->assertOk()
            ->assertDontSee('Visualiza tu proceso');

        $radicacion->etapas()->where('numero', 2)->update(['completada_en' => now()]);
        $radicacion->etapas()->where('numero', 3)->update(['completada_en' => now()]);
        $radicacion->etapas()->where('numero', 4)->update(['completada_en' => now()]);
        $radicacion->etapas()->where('numero', 5)->update(['completada_en' => now()]);
        app(RadicacionProcesoService::class)->sincronizarEstado($radicacion);

        $this->actingAs($usuario)->get(route('radicaciones.index'))
            ->assertOk()
            ->assertSee('Visualiza tu proceso')
            ->assertSee(route('radicaciones.documentos_proceso', $radicacion));
    }

    protected function crearDocumento(Radicacion $radicacion, int $numero, string $nombre, int $version = 1): EtapaDocumento
    {
        $etapa = $radicacion->etapas()->where('numero', $numero)->firstOrFail();

        return EtapaDocumento::query()->create([
            'radicacion_etapa_id' => $etapa->id,
            'version' => $version,
            'ruta' => 'documentos/'.$radicacion->id.'/etapa-'.$numero.'-v'.$version.'.pdf',
            'nombre_original' => $nombre,
            'tamano' => 100,
            'mime' => 'application/pdf',
            'sha256' => str_repeat('a', 64),
        ]);
    }

    public function test_pagina_de_documentos_muestra_todos_los_documentos_de_la_radicacion_en_orden_de_subida(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'docs@c.com', 'cedula' => '1000000014']);
        $radicacion = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000406']);
        $otra = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000407']);

        $d1 = $this->crearDocumento($radicacion, 2, 'version-uno.pdf', 1);
        $d1->forceFill(['created_at' => Carbon::parse('2026-12-09 15:40:00', 'America/Bogota')])->save();
        $d2 = $this->crearDocumento($radicacion, 2, 'version-dos.pdf', 2);
        $d2->forceFill(['created_at' => Carbon::parse('2026-12-09 15:45:00', 'America/Bogota')])->save();
        $this->crearDocumento($otra, 2, 'documento-otra-radicacion.pdf');

        foreach ([2, 3, 4, 5] as $numero) {
            $radicacion->etapas()->where('numero', $numero)->update([
                'completada_en' => Carbon::parse('2026-12-09 15:45:00', 'America/Bogota'),
            ]);
        }

        $resp = $this->actingAs($usuario)->get(route('radicaciones.documentos_proceso', $radicacion));
        $resp->assertOk();
        $resp->assertSee('version-uno.pdf');
        $resp->assertSee('version-dos.pdf');
        $resp->assertDontSee('documento-otra-radicacion.pdf');
        $pos1 = strpos($resp->getContent(), 'version-uno.pdf');
        $pos2 = strpos($resp->getContent(), 'version-dos.pdf');
        $this->assertNotFalse($pos1);
        $this->assertNotFalse($pos2);
        $this->assertLessThan($pos2, $pos1);
    }

    public function test_pagina_de_documentos_es_publica_cuando_etapa_5_esta_completa(): void
    {
        $operador = $this->crearOperador();
        $dueno = $this->usuarioConPermisoRadicaciones(['correo' => 'dueno@c.com', 'cedula' => '1000000015']);
        $radicacion = $this->crearRadicacion($dueno, $operador, ['numero' => 'RAD-2026-000408']);

        foreach ([2, 3, 4, 5] as $numero) {
            $radicacion->etapas()->where('numero', $numero)->update([
                'completada_en' => Carbon::parse('2026-12-09 15:45:00', 'America/Bogota'),
            ]);
        }

        $this->get(route('radicaciones.documentos_proceso', $radicacion))
            ->assertOk()
            ->assertSee('Documentos del proceso');
    }

    public function test_pagina_de_documentos_avisa_si_la_etapa_5_no_esta_completa(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'pendiente@c.com', 'cedula' => '1000000017']);
        $radicacion = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000409']);

        $this->crearDocumento($radicacion, 2, 'etapa-dos.pdf');
        $radicacion->etapas()->where('numero', 2)->update(['completada_en' => now()]);

        $this->actingAs($usuario)->get(route('radicaciones.documentos_proceso', $radicacion))
            ->assertOk()
            ->assertSee('El enlace estará disponible cuando la etapa 5 esté completada.')
            ->assertDontSee('etapa-dos.pdf');
    }

    public function test_panel_muestra_deuda_acumulada_de_todas_sus_radicaciones(): void
    {
        $operador = $this->crearOperador();
        $usuario = $this->usuarioConPermisoRadicaciones(['correo' => 'deuda@c.com', 'cedula' => '1000000007']);

        $primera = $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000301', 'valor_total' => 1000000]);
        $this->crearRadicacion($usuario, $operador, ['numero' => 'RAD-2026-000302', 'valor_total' => 1000000]);

        Pago::query()->create([
            'radicacion_id' => $primera->id,
            'monto' => 200000,
            'tipo' => Pago::TIPO_PAGO,
            'fecha' => now()->toDateString(),
            'registrado_por' => $operador->id,
        ]);

        $resp = $this->actingAs($usuario)->get(route('radicaciones.index'));
        $resp->assertOk();
        $resp->assertViewHas('deudaTotal', 1800000.0);
    }
}
