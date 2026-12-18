<?php

namespace Tests\Feature;

use App\Models\EtapaDocumento;
use App\Models\Firma;
use App\Models\Radicacion;
use App\Models\RadicacionEtapa;
use App\Models\Role;
use App\Models\User;
use App\Services\RadicacionProcesoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaveDocumentosTest extends TestCase
{
    use RefreshDatabase;

    protected User $programador;
    protected Radicacion $radicacion;
    protected EtapaDocumento $documento;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $rol = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);
        Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->programador = User::factory()->sinCambioObligatorio()->create(['rol_id' => $rol->id]);

        $this->radicacion = Radicacion::query()->create([
            'numero' => 'RAD-CLV-000001',
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'titular_nombre' => 'Titular Clave',
            'titular_cedula' => '9000000002',
            'titular_correo' => 'clave@prueba.co',
            'valor_total' => 0,
            'total_pagado' => 0,
            'datos_formulario' => [],
            'identificador_envio' => 'clv-000001',
        ]);
        app(RadicacionProcesoService::class)->inicializar($this->radicacion);
        $this->radicacion->refresh();

        RadicacionEtapa::query()
            ->where('radicacion_id', $this->radicacion->id)
            ->where('numero', '>=', 2)
            ->update(['completada_en' => now()]);

        $etapa = RadicacionEtapa::query()
            ->where('radicacion_id', $this->radicacion->id)
            ->where('numero', 2)
            ->firstOrFail();

        $ruta = 'radicaciones_etapas/'.$this->radicacion->id.'/audiencia.pdf';
        Storage::disk('local')->put($ruta, '%PDF-1.4 audiencia');

        $this->documento = EtapaDocumento::query()->create([
            'radicacion_etapa_id' => $etapa->id,
            'version' => 1,
            'ruta' => $ruta,
            'nombre_original' => 'audiencia.pdf',
            'tamano' => Storage::disk('local')->size($ruta),
            'mime' => 'application/pdf',
            'sha256' => hash('sha256', '%PDF-1.4 audiencia'),
            'subido_por_id' => $this->programador->id,
        ]);
    }

    protected function generarClave(): string
    {
        $respuesta = $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.clave_documentos.generar', $this->radicacion)
        );
        $respuesta->assertRedirect();

        return (string) session()->get('clave_generada', '');
    }

    public function test_gestion_genera_una_clave_que_no_se_guarda_en_texto_plano(): void
    {
        $respuesta = $this->actingAs($this->programador)->post(
            route('gestion_radicaciones.clave_documentos.generar', $this->radicacion)
        );

        $respuesta->assertRedirect();
        $respuesta->assertSessionHas('clave_generada');
        $clave = (string) session('clave_generada');
        $this->assertNotSame('', $clave);

        $this->radicacion->refresh();
        $this->assertNotNull($this->radicacion->clave_documentos_hash);
        $this->assertNotSame($clave, $this->radicacion->clave_documentos_hash);
        $this->assertDatabaseHas('registro_actividad', ['accion' => 'radicacion.clave_documentos_generada']);
    }

    public function test_la_clave_se_ve_en_la_ficha_sin_volver_a_generarla(): void
    {
        $clave = $this->generarClave();

        $this->actingAs($this->programador)
            ->get(route('gestion_radicaciones.show', $this->radicacion))
            ->assertOk()
            ->assertSee($clave);

        $this->actingAs($this->programador)
            ->get(route('gestion_radicaciones.index'))
            ->assertSee(route('gestion_radicaciones.show', $this->radicacion), false);
    }

    public function test_sin_clave_la_pagina_muestra_los_documentos(): void
    {
        $this->get(route('radicaciones.documentos_proceso', $this->radicacion))
            ->assertOk()
            ->assertSee('audiencia.pdf')
            ->assertDontSee('Documentos protegidos');
    }

    public function test_con_clave_la_pagina_pide_la_clave_y_no_muestra_documentos(): void
    {
        $this->generarClave();

        $respuesta = $this->get(route('radicaciones.documentos_proceso', $this->radicacion));
        $respuesta->assertOk();
        $respuesta->assertSee('Documentos protegidos');
        $respuesta->assertDontSee('audiencia.pdf');
    }

    public function test_clave_incorrecta_no_desbloquea(): void
    {
        $this->generarClave();

        $this->post(route('radicaciones.documentos_proceso.clave', $this->radicacion), ['clave' => 'ERRADA123'])
            ->assertSessionHasErrors('clave');

        $this->get(route('radicaciones.documentos_proceso', $this->radicacion))
            ->assertDontSee('audiencia.pdf');
    }

    public function test_clave_correcta_muestra_los_documentos(): void
    {
        $clave = $this->generarClave();

        $this->post(route('radicaciones.documentos_proceso.clave', $this->radicacion), ['clave' => $clave])
            ->assertRedirect(route('radicaciones.documentos_proceso', $this->radicacion));

        $this->get(route('radicaciones.documentos_proceso', $this->radicacion))
            ->assertOk()
            ->assertSee('audiencia.pdf');
    }

    public function test_el_pdf_directo_tambien_exige_la_clave(): void
    {
        $clave = $this->generarClave();
        $url = route('radicaciones.documentos.descargar', [$this->radicacion, $this->documento, 'inline' => 1]);

        $this->get($url)->assertForbidden();

        $this->post(route('radicaciones.documentos_proceso.clave', $this->radicacion), ['clave' => $clave]);

        $this->get($url)->assertOk();
    }

    public function test_cambiar_la_clave_cierra_los_accesos_anteriores(): void
    {
        $clave = $this->generarClave();
        $this->post(route('radicaciones.documentos_proceso.clave', $this->radicacion), ['clave' => $clave]);

        $this->actingAs($this->programador)->post(route('gestion_radicaciones.clave_documentos.generar', $this->radicacion));

        $this->get(route('radicaciones.documentos_proceso', $this->radicacion))
            ->assertDontSee('audiencia.pdf');
    }

    public function test_cliente_de_la_firma_ve_los_documentos_sin_clave(): void
    {
        $firma = Firma::query()->create([
            'nombre' => 'Firma Clave',
            'nombre_normalizado' => 'firma clave',
            'activa' => true,
        ]);
        $this->radicacion->firma_id = $firma->id;
        $this->radicacion->save();
        $cliente = User::factory()->sinCambioObligatorio()->create([
            'rol_id' => Role::query()->where('slug', 'usuario')->firstOrFail()->id,
            'firma_id' => $firma->id,
        ]);

        $this->generarClave();

        $this->actingAs($cliente)->get(route('radicaciones.documentos_proceso', $this->radicacion))
            ->assertOk()
            ->assertSee('audiencia.pdf');
    }

    public function test_quitar_la_clave_abre_el_enlace(): void
    {
        $this->generarClave();

        $this->actingAs($this->programador)->post(route('gestion_radicaciones.clave_documentos.quitar', $this->radicacion));

        $this->get(route('radicaciones.documentos_proceso', $this->radicacion))
            ->assertOk()
            ->assertSee('audiencia.pdf');
    }
}
