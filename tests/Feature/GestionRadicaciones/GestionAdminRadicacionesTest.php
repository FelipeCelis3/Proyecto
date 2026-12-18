<?php

namespace Tests\Feature\GestionRadicaciones;

use App\Models\EtapaDocumento;
use App\Models\Firma;
use App\Models\Modulo;
use App\Models\Radicacion;
use App\Models\RadicacionArchivo;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use App\Services\RadicacionProcesoService;
use Database\Seeders\ModuloPermisoSeeder;
use Database\Seeders\PermisosGestionRadicacionesSeeder;
use Database\Seeders\PermisosNuevosModulosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GestionAdminRadicacionesTest extends TestCase
{
    use RefreshDatabase;

    protected User $administrador;
    protected User $programador;
    protected User $operador;
    protected User $cliente;
    protected Firma $firma;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['Administrador', 'administrador'], ['Programador', 'programador'], ['Operador', 'operador'], ['Usuario', 'usuario']] as [$nombre, $slug]) {
            Role::query()->create(['nombre' => $nombre, 'slug' => $slug]);
        }

        config(['modulos' => [
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            ['slug' => 'gestion_radicaciones', 'nombre' => 'Gestión de radicaciones', 'activo' => true, 'acciones' => ['ver', 'crear', 'editar']],
            ['slug' => 'mis_casos', 'nombre' => 'Mis casos', 'activo' => true, 'acciones' => ['ver', 'editar']],
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true, 'acciones' => ['ver', 'crear', 'editar']],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);
        $this->seed(PermisosGestionRadicacionesSeeder::class);
        $this->seed(PermisosNuevosModulosSeeder::class);

        $moduloRadicaciones = Modulo::query()->where('slug', 'radicaciones')->firstOrFail();
        $permisoVerRadicaciones = $moduloRadicaciones->permisos()->where('accion', 'ver')->firstOrFail();
        Role::query()->where('slug', 'usuario')->firstOrFail()
            ->permisos()->syncWithoutDetaching([$permisoVerRadicaciones->id]);

        $this->administrador = $this->crearUsuario('administrador', 'admin@permisos.prueba', '9100000001');
        $this->programador = $this->crearUsuario('programador', 'prog@permisos.prueba', '9100000002');
        $this->operador = $this->crearUsuario('operador', 'op@permisos.prueba', '9100000003');
        $this->cliente = $this->crearUsuario('usuario', 'cliente@permisos.prueba', '9100000004');

        $this->firma = Firma::query()->create([
            'nombre' => 'Firma Permisos',
            'nombre_normalizado' => app(FirmaService::class)->normalizar('Firma Permisos'),
            'activa' => true,
            'operador_id' => $this->operador->id,
        ]);
        $this->cliente->firma_id = $this->firma->id;
        $this->cliente->save();
        $this->cliente->limpiarCachePermisos();
    }

    protected function crearUsuario(string $slug, string $correo, string $cedula): User
    {
        $rol = Role::query()->where('slug', $slug)->firstOrFail();
        $usuario = User::factory()->sinCambioObligatorio()->create([
            'nombre' => ucfirst($slug).' Permisos',
            'correo' => $correo,
            'cedula' => $cedula,
            'rol_id' => $rol->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($usuario);
        $usuario->limpiarCachePermisos();

        return $usuario;
    }

    protected function crearRadicacion(string $numero): Radicacion
    {
        $radicacion = Radicacion::query()->create([
            'numero' => $numero,
            'usuario_id' => $this->cliente->id,
            'operador_id' => $this->operador->id,
            'firma_id' => $this->firma->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'titular_nombre' => $this->cliente->nombre,
            'titular_cedula' => $this->cliente->cedula,
            'titular_correo' => $this->cliente->correo,
            'valor_total' => 1000000,
            'total_pagado' => 0,
            'datos_formulario' => [],
            'identificador_envio' => 'admin-'.$numero,
        ]);

        app(RadicacionProcesoService::class)->inicializar($radicacion);

        return $radicacion->refresh();
    }

    public function test_menu_muestra_gestion_solo_al_administrador_y_procesos_al_operador(): void
    {
        $adminMenu = $this->actingAs($this->administrador)->get(route('inicio'));
        $adminMenu->assertOk();
        $adminMenu->assertSee(route('gestion_radicaciones.index'), false);
        $adminMenu->assertSee('Gestión de radicaciones');

        $operadorMenu = $this->actingAs($this->operador)->get(route('inicio'));
        $operadorMenu->assertOk();
        $operadorMenu->assertSee(route('mis_casos.index'), false);
        $operadorMenu->assertSee('Procesos');

        $clienteMenu = $this->actingAs($this->cliente)->get(route('inicio'));
        $clienteMenu->assertOk();
        $clienteMenu->assertDontSee('Gestión de radicaciones');
        $clienteMenu->assertDontSee('Procesos');

        $this->actingAs($this->cliente)->get(route('gestion_radicaciones.index'))->assertForbidden();
        $this->actingAs($this->operador)->get(route('gestion_radicaciones.index'))->assertForbidden();
    }

    public function test_programador_puede_avanzar_sin_espera_con_y_sin_pdf_y_quitar_pdf(): void
    {
        config([
            'proceso.dias_espera_habiles' => 30,
            'proceso.etapas.1.dias_espera_habiles' => 30,
            'proceso.etapas.2.dias_espera_habiles' => 30,
            'proceso.etapas.3.dias_espera_habiles' => 30,
            'proceso.etapas.4.dias_espera_habiles' => 30,
            'proceso.etapas.5.dias_espera_habiles' => 30,
        ]);

        $radicacion = $this->crearRadicacion('RAD-ADM-000001');

        $this->actingAs($this->administrador)->post(route('gestion_radicaciones.etapas.avanzar', $radicacion), [
            'nota' => 'Intento del administrador',
        ])->assertForbidden();

        $sinPdf = $this->actingAs($this->programador)->post(route('gestion_radicaciones.etapas.avanzar', $radicacion), [
            'nota' => 'Avance autorizado por el programador',
        ]);
        $sinPdf->assertRedirect();
        $this->assertNotNull($radicacion->etapas()->where('numero', 2)->first()?->completada_en);
        $this->assertNull($radicacion->etapas()->where('numero', 3)->first()?->completada_en);

        $conPdf = $this->actingAs($this->programador)->call(
            'POST',
            route('gestion_radicaciones.etapas.avanzar', $radicacion),
            ['nota' => 'Avance con PDF'],
            [],
            ['documento' => UploadedFile::fake()->createWithContent('etapa3.pdf', '%PDF-1.4 etapa 3')]
        );
        $conPdf->assertRedirect();
        $this->assertNotNull($radicacion->etapas()->where('numero', 3)->first()?->completada_en);
        $documento = EtapaDocumento::query()->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($documento->ruta));

        $quitar = $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.documentos.quitar', [$radicacion, $documento]),
            ['nota' => 'Se retira PDF incorrecto']
        );
        $quitar->assertRedirect();
        $this->assertDatabaseCount('etapa_documentos', 0);
        $this->assertNull($radicacion->etapas()->where('numero', 3)->first()?->completada_en);
        $this->assertSame(Radicacion::ESTADO_EN_PROCESO, $radicacion->fresh()->estado);
        $this->assertFalse(Storage::disk('local')->exists($documento->ruta));

        $this->assertDatabaseHas('radicacion_cambios', [
            'radicacion_id' => $radicacion->id,
            'campo' => 'etapa_avanzada',
        ]);
        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $this->programador->id,
            'accion' => 'radicacion.etapa_avanzada_programador',
        ]);
    }

    public function test_programador_puede_volver_etapa_sin_quitar_pdf(): void
    {
        $radicacion = $this->crearRadicacion('RAD-ADM-000005');

        $this->actingAs($this->programador)->post(route('gestion_radicaciones.etapas.avanzar', $radicacion), [
            'nota' => 'Avance',
        ])->assertRedirect();
        $this->assertNotNull($radicacion->etapas()->where('numero', 2)->first()?->completada_en);

        $this->actingAs($this->administrador)->post(route('gestion_radicaciones.etapas.volver', $radicacion), [
            'nota' => 'Intento',
        ])->assertForbidden();

        $this->actingAs($this->programador)->post(route('gestion_radicaciones.etapas.volver', $radicacion), [
            'nota' => 'Se devuelve para revisar',
        ])->assertRedirect();

        $this->assertNull($radicacion->etapas()->where('numero', 2)->first()?->completada_en);
        $this->assertSame(Radicacion::ESTADO_EN_PROCESO, $radicacion->fresh()->estado);
        $this->assertDatabaseHas('radicacion_cambios', [
            'radicacion_id' => $radicacion->id,
            'campo' => 'etapa_devuelta',
            'motivo' => 'Se devuelve para revisar',
        ]);
        $this->actingAs($this->programador)->get(route('gestion_radicaciones.show', $radicacion))
            ->assertSee('Se devuelve para revisar');
    }

    public function test_programador_puede_quitar_archivo_adjunto_y_queda_registro(): void
    {
        $radicacion = $this->crearRadicacion('RAD-ADM-000002');
        $ruta = 'radicaciones/'.$radicacion->id.'/soporte.pdf';
        Storage::disk('local')->put($ruta, '%PDF-1.4 adjunto');
        $archivo = RadicacionArchivo::query()->create([
            'radicacion_id' => $radicacion->id,
            'nombre_original' => 'soporte.pdf',
            'nombre_almacenado' => 'soporte.pdf',
            'ruta' => $ruta,
            'tamano' => Storage::disk('local')->size($ruta),
            'mime' => 'application/pdf',
            'hash_sha256' => hash('sha256', '%PDF-1.4 adjunto'),
        ]);

        $this->actingAs($this->operador)->post(
            route('gestion_radicaciones.archivos.quitar', [$radicacion, $archivo]),
            ['nota' => 'Intento']
        )->assertForbidden();

        $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.archivos.quitar', [$radicacion, $archivo]),
            ['nota' => 'Adjunto duplicado']
        )->assertRedirect();

        $this->assertDatabaseCount('radicacion_archivos', 0);
        $this->assertFalse(Storage::disk('local')->exists($ruta));
        $this->assertDatabaseHas('registro_actividad', ['accion' => 'radicacion.archivo_quitado_programador']);
    }

    public function test_papelera_solo_programador_y_restauracion(): void
    {
        $radicacion = $this->crearRadicacion('RAD-ADM-000003');

        $this->actingAs($this->cliente)->get(route('gestion_radicaciones.papelera'))->assertForbidden();
        $this->actingAs($this->administrador)->get(route('gestion_radicaciones.papelera'))->assertForbidden();

        $papelera = $this->actingAs($this->programador)->get(route('gestion_radicaciones.papelera'));
        $papelera->assertOk();
        $papelera->assertSee('No hay radicaciones en la papelera.');

        $eliminar = $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.eliminar', $radicacion),
            ['nota' => 'Se elimina por error del formulario']
        );
        $eliminar->assertRedirect(route('gestion_radicaciones.index'));

        $this->assertNotNull($radicacion->fresh()->deleted_at);
        $this->assertSame($this->programador->id, (int) $radicacion->fresh()->eliminada_por_id);
        $this->actingAs($this->programador)->get(route('gestion_radicaciones.index'))
            ->assertDontSee($radicacion->numero);
        $this->actingAs($this->cliente)->get(route('radicaciones.show', $radicacion))->assertNotFound();

        $papeleraLlena = $this->actingAs($this->programador)->get(route('gestion_radicaciones.papelera'));
        $papeleraLlena->assertOk();
        $papeleraLlena->assertSee($radicacion->numero);
        $papeleraLlena->assertSee('Se elimina por error del formulario');

        $this->actingAs($this->administrador)->post(
            route('gestion_radicaciones.papelera.restaurar', $radicacion->id),
            ['nota' => 'Intento']
        )->assertForbidden();

        $restaurar = $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.papelera.restaurar', $radicacion->id),
            ['nota' => 'Era un error, se restaura']
        );
        $restaurar->assertRedirect(route('gestion_radicaciones.show', $radicacion));

        $this->assertNull($radicacion->fresh()->deleted_at);
        $this->assertNull($radicacion->fresh()->eliminada_por_id);
        $this->actingAs($this->programador)->get(route('gestion_radicaciones.index'))
            ->assertSee($radicacion->numero);

        $this->assertDatabaseHas('radicacion_cambios', ['radicacion_id' => $radicacion->id, 'campo' => 'eliminada']);
        $this->assertDatabaseHas('radicacion_cambios', ['radicacion_id' => $radicacion->id, 'campo' => 'restaurada']);
        $this->assertDatabaseHas('registro_actividad', ['accion' => 'radicacion.eliminada']);
        $this->assertDatabaseHas('registro_actividad', ['accion' => 'radicacion.restaurada']);
    }

    public function test_pestanas_sin_y_con_operadora_y_firmas_por_operadora(): void
    {
        $conOperadora = $this->crearRadicacion('RAD-TAB-000001');
        $sinOperadora = $this->crearRadicacion('RAD-TAB-000002');
        $sinOperadora->operador_id = null;
        $sinOperadora->save();

        $sin = $this->actingAs($this->programador)->get(route('gestion_radicaciones.index', ['vista' => 'sin_operadora']));
        $sin->assertOk();
        $sin->assertSee($sinOperadora->numero);
        $sin->assertDontSee($conOperadora->numero);

        $con = $this->actingAs($this->programador)->get(route('gestion_radicaciones.index', ['vista' => 'con_operadora']));
        $con->assertOk();
        $con->assertSee($conOperadora->numero);
        $con->assertDontSee($sinOperadora->numero);
        $con->assertSee('Firmas por operadora');
        $con->assertSee($this->firma->nombre);
    }

    public function test_acciones_exigen_nota(): void
    {
        $radicacion = $this->crearRadicacion('RAD-ADM-000004');

        $respuesta = $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.eliminar', $radicacion),
            ['nota' => '']
        );

        $respuesta->assertSessionHasErrors('nota');
        $this->assertNull($radicacion->fresh()->deleted_at);
    }

    public function test_programador_puede_eliminar_y_restaurar_usuario_con_papelera(): void
    {
        $this->actingAs($this->administrador)->post(route('usuarios.eliminar', $this->operador), [
            'nota' => 'Intento',
        ])->assertForbidden();

        $eliminar = $this->actingAs($this->programador)->post(route('usuarios.eliminar', $this->operador), [
            'nota' => 'Ya no trabaja en el centro',
        ]);
        $eliminar->assertRedirect(route('usuarios.index'));
        $this->assertSoftDeleted('usuarios', ['id' => $this->operador->id]);

        $this->actingAs($this->programador)->get(route('usuarios.papelera'))
            ->assertOk()
            ->assertSee($this->operador->correo)
            ->assertSee('Ya no trabaja en el centro');

        $this->actingAs($this->programador)->post(route('usuarios.eliminar', $this->programador), [
            'nota' => 'Intento propio',
        ])->assertSessionHasErrors('nota');

        $this->actingAs($this->programador)->post(route('usuarios.restaurar', $this->operador->id), [
            'nota' => 'Regresa al equipo',
        ])->assertRedirect();
        $this->assertNotSoftDeleted('usuarios', ['id' => $this->operador->id]);
        $this->assertDatabaseHas('registro_actividad', ['accion' => 'eliminar_usuario']);
        $this->assertDatabaseHas('registro_actividad', ['accion' => 'restaurar_usuario']);
    }

    public function test_usuario_en_papelera_no_puede_ingresar(): void
    {
        $this->actingAs($this->programador)->post(route('usuarios.eliminar', $this->operador), [
            'nota' => 'Baja',
        ])->assertRedirect();

        $this->assertNull(User::query()->where('correo', $this->operador->correo)->first());
    }
}
