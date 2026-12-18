<?php

namespace Tests\Feature\Radicaciones;

use App\Models\Firma;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use App\Services\RadicacionProcesoService;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentosEtapaTest extends TestCase
{
    use RefreshDatabase;

    protected User $administrador;
    protected User $operador;
    protected User $otroOperador;
    protected User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['Administrador', 'administrador'],
            ['Operador', 'operador'],
            ['Usuario', 'usuario'],
        ] as [$nombre, $slug]) {
            Role::query()->create(['nombre' => $nombre, 'slug' => $slug]);
        }

        config(['modulos' => [
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            [
                'slug' => 'gestion_radicaciones',
                'nombre' => 'Gestión de radicaciones',
                'activo' => true,
                'acciones' => ['ver', 'crear', 'editar'],
            ],
            [
                'slug' => 'mis_casos',
                'nombre' => 'Mis casos',
                'activo' => true,
                'acciones' => ['ver', 'editar'],
            ],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);

        $this->asignarPermisos('usuario', 'radicaciones', ['ver']);
        $this->asignarPermisos('administrador', 'gestion_radicaciones', ['ver', 'crear', 'editar']);
        $this->asignarPermisos('operador', 'mis_casos', ['ver', 'editar']);

        $this->administrador = $this->crearUsuario('administrador', 'admin@etapas.prueba', '9000000001');
        $this->operador = $this->crearUsuario('operador', 'op@etapas.prueba', '9000000002', ['orden' => 1]);
        $this->otroOperador = $this->crearUsuario('operador', 'op2@etapas.prueba', '9000000003', ['orden' => 2]);
        $this->usuario = $this->crearUsuario('usuario', 'titular@etapas.prueba', '9000000004');

        Storage::fake('local');
    }

    protected function asignarPermisos(string $rolSlug, string $moduloSlug, array $acciones): void
    {
        $rol = Role::query()->where('slug', $rolSlug)->firstOrFail();
        $modulo = \App\Models\Modulo::query()->where('slug', $moduloSlug)->firstOrFail();
        $permisos = $modulo->permisos()->whereIn('accion', $acciones)->pluck('id')->all();
        $rol->permisos()->syncWithoutDetaching($permisos);
    }

    protected function crearUsuario(string $rolSlug, string $correo, string $cedula, array $extra = []): User
    {
        $rol = Role::query()->where('slug', $rolSlug)->firstOrFail();
        $usuario = User::factory()->sinCambioObligatorio()->create(array_merge([
            'nombre' => 'Usuario '.ucfirst($rolSlug),
            'correo' => $correo,
            'cedula' => $cedula,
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

    protected function crearRadicacion(?User $operador = null): Radicacion
    {
        $operador ??= $this->operador;
        $firma = $this->crearFirma('Firma '.$operador->id, $operador);

        $radicacion = Radicacion::query()->create([
            'numero' => 'RAD-2026-'.str_pad((string) (Radicacion::query()->count() + 1), 6, '0', STR_PAD_LEFT),
            'usuario_id' => $this->usuario->id,
            'operador_id' => $operador->id,
            'firma_id' => $firma->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'tipo_tramite' => 'conciliacion_extrajudicial',
            'area_tramite' => 'judicial',
            'titular_nombre' => $this->usuario->nombre,
            'titular_cedula' => $this->usuario->cedula,
            'datos_formulario' => [],
            'identificador_envio' => 'etapa-'.uniqid(),
        ]);

        app(RadicacionProcesoService::class)->inicializar($radicacion);

        return $radicacion->refresh();
    }

    protected function pdf(string $nombre = 'etapa.pdf'): UploadedFile
    {
        $contenido = "%PDF-1.4\n"
            ."1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\n"
            ."trailer\n<< /Root 1 0 R >>\n%%EOF";

        $ruta = tempnam(sys_get_temp_dir(), 'pdf_');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, $nombre, 'application/pdf', null, true);
    }

    public function test_subir_pdf_de_la_etapa_actual_la_completa_y_crea_version(): void
    {
        $radicacion = $this->crearRadicacion();

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.etapas.documento', [$radicacion, 2]), [
                'documento' => $this->pdf(),
            ])
            ->assertSessionHasNoErrors();

        $etapa = $radicacion->etapas()->where('numero', 2)->firstOrFail();
        $this->assertNotNull($etapa->completada_en);
        $this->assertDatabaseHas('etapa_documentos', [
            'radicacion_etapa_id' => $etapa->id,
            'version' => 1,
            'mime' => 'application/pdf',
        ]);
        $this->assertSame(3, $radicacion->fresh()->etapaActual()?->numero);
    }

    public function test_no_permite_subir_pdf_de_una_etapa_que_no_es_la_actual(): void
    {
        $radicacion = $this->crearRadicacion();

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.etapas.documento', [$radicacion, 4]), [
                'documento' => $this->pdf(),
            ])
            ->assertSessionHasErrors('documento');

        $this->assertDatabaseCount('etapa_documentos', 0);
    }

    public function test_no_permite_subir_si_no_se_cumple_la_espera(): void
    {
        config(['proceso.etapas' => array_map(function ($etapa) {
            if ((int) $etapa['numero'] === 2) {
                $etapa['dias_espera_habiles'] = 5;
            }

            return $etapa;
        }, config('proceso.etapas'))]);

        $radicacion = $this->crearRadicacion();

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.etapas.documento', [$radicacion, 2]), [
                'documento' => $this->pdf(),
            ])
            ->assertSessionHasErrors('documento');

        $this->assertDatabaseCount('etapa_documentos', 0);
        $this->assertNull($radicacion->etapas()->where('numero', 2)->firstOrFail()->completada_en);
    }

    public function test_solo_pdf_valido_se_acepta(): void
    {
        $radicacion = $this->crearRadicacion();

        $archivo = UploadedFile::fake()->createWithContent('falso.pdf', 'no es un pdf');

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.etapas.documento', [$radicacion, 2]), [
                'documento' => $archivo,
            ])
            ->assertSessionHasErrors('documento');

        $this->assertDatabaseCount('etapa_documentos', 0);
    }

    public function test_descarga_de_pdf_respeta_permisos(): void
    {
        $radicacion = $this->crearRadicacion();

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.etapas.documento', [$radicacion, 2]), [
                'documento' => $this->pdf(),
            ])->assertSessionHasNoErrors();

        $documento = $radicacion->etapaDocumentos()->firstOrFail();

        // La descarga del titular solo se habilita con la etapa 5 completa.
        $radicacion->etapas()->where('numero', 5)->update(['completada_en' => now()]);

        // Titular dueño de la radicación.
        $this->actingAs($this->usuario)
            ->get(route('radicaciones.documentos.descargar', [$radicacion, $documento]))
            ->assertOk();

        // Gestión.
        $this->actingAs($this->administrador)
            ->get(route('gestion_radicaciones.documentos.descargar', [$radicacion, $documento]))
            ->assertOk();

        // Operadora asignada.
        $this->actingAs($this->operador)
            ->get(route('mis_casos.documentos.descargar', [$radicacion, $documento]))
            ->assertOk();

        // Otra operadora no asignada.
        $this->actingAs($this->otroOperador)
            ->get(route('mis_casos.documentos.descargar', [$radicacion, $documento]))
            ->assertNotFound();
    }

    public function test_otro_usuario_no_puede_descargar_el_pdf_del_titular(): void
    {
        $radicacion = $this->crearRadicacion();

        $this->actingAs($this->administrador)
            ->post(route('gestion_radicaciones.etapas.documento', [$radicacion, 2]), [
                'documento' => $this->pdf(),
            ])->assertSessionHasNoErrors();

        $documento = $radicacion->etapaDocumentos()->firstOrFail();
        $otro = $this->crearUsuario('usuario', 'otro@etapas.prueba', '9000000005');

        $this->actingAs($otro)
            ->get(route('radicaciones.documentos.descargar', [$radicacion, $documento]))
            ->assertNotFound();
    }

    public function test_mis_casos_solo_muestra_y_permite_subir_casos_asignados(): void
    {
        $propio = $this->crearRadicacion($this->operador);
        $ajeno = $this->crearRadicacion($this->otroOperador);

        $respuesta = $this->actingAs($this->operador)->get(route('mis_casos.index'));
        $respuesta->assertOk();
        $respuesta->assertSee($propio->numero);
        $respuesta->assertDontSee($ajeno->numero);

        $this->actingAs($this->operador)
            ->get(route('mis_casos.show', $ajeno))
            ->assertNotFound();

        $this->actingAs($this->operador)
            ->post(route('mis_casos.etapas.documento', [$propio, 2]), [
                'documento' => $this->pdf(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($propio->etapas()->where('numero', 2)->firstOrFail()->completada_en);

        $this->actingAs($this->operador)
            ->post(route('mis_casos.etapas.documento', [$ajeno, 2]), [
                'documento' => $this->pdf(),
            ])
            ->assertNotFound();
    }

    public function test_no_existe_ruta_para_borrar_documentos_de_etapa(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('gestion_radicaciones.documentos.destroy'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('mis_casos.documentos.destroy'));
    }
}
