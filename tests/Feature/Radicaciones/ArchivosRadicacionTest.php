<?php

namespace Tests\Feature\Radicaciones;

use App\Models\Radicacion;
use App\Models\RadicacionArchivo;
use App\Models\Role;
use App\Models\User;
use App\Services\PermisosService;
use Database\Seeders\ModuloPermisoSeeder;
use Database\Seeders\PermisosGestionRadicacionesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArchivosRadicacionTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolUsuario;
    protected Role $rolOperador;
    protected Role $rolAdministrador;
    protected User $administrador;
    protected string $entrada;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['Usuario', 'usuario'],
            ['Operador', 'operador'],
            ['Administrador', 'administrador'],
            ['Programador', 'programador'],
        ] as [$nombre, $slug]) {
            Role::query()->create(['nombre' => $nombre, 'slug' => $slug]);
        }

        $this->rolUsuario = Role::query()->where('slug', 'usuario')->firstOrFail();
        $this->rolOperador = Role::query()->where('slug', 'operador')->firstOrFail();
        $this->rolAdministrador = Role::query()->where('slug', 'administrador')->firstOrFail();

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

        $moduloRadicaciones = \App\Models\Modulo::query()->where('slug', 'radicaciones')->firstOrFail();
        $permisoVer = $moduloRadicaciones->permisos()->where('accion', 'ver')->firstOrFail();
        $this->rolUsuario->permisos()->syncWithoutDetaching([$permisoVer->id]);

        $this->administrador = User::factory()->sinCambioObligatorio()->create([
            'nombre' => 'Administrador Prueba',
            'correo' => 'admin@archivos.prueba',
            'cedula' => '9000000001',
            'rol_id' => $this->rolAdministrador->id,
            'password' => Hash::make('Temporal123'),
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($this->administrador);

        config([
            'radicacion.campos_sistema' => [
                'nombre' => 'nombre',
                'correo' => 'correo',
                'cedula' => 'cedula',
                'firma' => 'firma',
                'tipo_proceso' => 'tipo_proceso',
            ],
            'radicacion.webhook_secret' => 'secreto-prueba',
            'radicacion.webhook_header' => 'X-Radicacion-Firma',
            'radicacion.ips_permitidas' => [],
            'radicacion.archivos.destino_path' => 'radicaciones_prueba',
            'radicacion.archivos.max_archivos' => 5,
            'radicacion.archivos.max_bytes' => 200 * 1024 * 1024,
            'radicacion.archivos.max_total_bytes' => 200 * 1024 * 1024,
        ]);

        Storage::fake('local');

        $this->entrada = storage_path('app/testing_entrada_'.Str::random(8));
        File::ensureDirectoryExists($this->entrada);
        config(['radicacion.archivos.entrada_path' => $this->entrada]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->entrada);

        parent::tearDown();
    }

    protected function crearOperadora(): User
    {
        $usuario = User::factory()->sinCambioObligatorio()->create([
            'nombre' => 'Operadora Prueba',
            'correo' => 'operadora@archivos.prueba',
            'cedula' => '2000000001',
            'rol_id' => $this->rolOperador->id,
            'activo' => true,
            'orden' => 1,
            'password' => Hash::make('Temporal123'),
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($usuario);

        return $usuario;
    }

    /** @return array<string,mixed> */
    protected function payload(array $override = []): array
    {
        return array_merge([
            'identificador_envio' => 'env-'.Str::random(10),
            'nombre' => 'Persona Prueba',
            'correo' => 'persona@archivos.prueba',
            'cedula' => '1234567890',
            'firma' => 'Firma de archivos',
            'tipo_proceso' => 'conciliacion_extrajudicial',
            'area' => 'laboral',
        ], $override);
    }

    /** @return array{nombre:string,tamano:int,tipo:string,sha256:string} */
    protected function crearArchivo(string $nombre, string $contenido = "Contenido de prueba\n"): array
    {
        $ruta = $this->entrada.DIRECTORY_SEPARATOR.$nombre;
        File::put($ruta, $contenido);

        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return [
            'nombre' => $nombre,
            'tamano' => (int) filesize($ruta),
            'tipo' => (string) $finfo->file($ruta),
            'sha256' => hash('sha256', $contenido),
        ];
    }

    protected function postFirmado(array $payload)
    {
        $json = json_encode($payload);
        $firma = hash_hmac('sha256', $json, (string) config('radicacion.webhook_secret'));

        return $this->call('POST', '/api/radicaciones/recepcion', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RADICACION_FIRMA' => 'sha256='.$firma,
        ], $json);
    }

    protected function crearRadicacionConArchivo(string $sufijo = '1'): array
    {
        $archivo = $this->crearArchivo("demanda-{$sufijo}.txt", "Contenido {$sufijo}\n");
        $payload = $this->payload([
            'identificador_envio' => 'env-'.$sufijo,
            'correo' => "persona-{$sufijo}@archivos.prueba",
            'cedula' => '12345678'.$sufijo,
            'archivos' => [$archivo],
        ]);

        $respuesta = $this->postFirmado($payload);
        $respuesta->assertStatus(201);

        $radicacion = Radicacion::query()->where('identificador_envio', 'env-'.$sufijo)->firstOrFail();

        return [$radicacion, RadicacionArchivo::query()->where('radicacion_id', $radicacion->id)->firstOrFail(), "Contenido {$sufijo}\n"];
    }

    public function test_recepcion_guarda_archivos_y_los_mueve_al_disco_privado(): void
    {
        Notification::fake();
        $this->crearOperadora();

        $contenido = "Contenido del documento\n";
        $meta = $this->crearArchivo('demanda.txt', $contenido);
        $origen = $this->entrada.DIRECTORY_SEPARATOR.'demanda.txt';

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$meta]]));
        $respuesta->assertStatus(201);

        $radicacion = Radicacion::query()->firstOrFail();
        $archivo = RadicacionArchivo::query()->where('radicacion_id', $radicacion->id)->firstOrFail();

        $this->assertSame('demanda.txt', $archivo->nombre_original);
        $this->assertSame(strlen($contenido), $archivo->tamano);
        $this->assertSame(hash('sha256', $contenido), $archivo->hash_sha256);
        $this->assertNotSame('demanda.txt', $archivo->nombre_almacenado);
        $this->assertStringStartsWith('radicaciones_prueba/'.$radicacion->id.'/', $archivo->ruta);
        $this->assertTrue(Storage::disk('local')->exists($archivo->ruta));
        $this->assertFalse(File::exists($origen));
    }

    public function test_rechaza_hash_incorrecto_y_no_crea_nada(): void
    {
        $this->crearOperadora();
        $meta = $this->crearArchivo('demanda.txt');
        $meta['sha256'] = str_repeat('a', 64);
        $origen = $this->entrada.DIRECTORY_SEPARATOR.'demanda.txt';

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$meta]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
        $this->assertDatabaseCount('radicacion_archivos', 0);
        $this->assertTrue(File::exists($origen));
    }

    public function test_rechaza_archivo_que_no_esta_en_la_carpeta_de_entrada(): void
    {
        $this->crearOperadora();

        $respuesta = $this->postFirmado($this->payload(['archivos' => [[
            'nombre' => 'no-existe.txt',
            'tamano' => 10,
            'tipo' => 'text/plain',
            'sha256' => str_repeat('b', 64),
        ]]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_nombre_con_ruta(): void
    {
        $this->crearOperadora();

        $respuesta = $this->postFirmado($this->payload(['archivos' => [[
            'nombre' => '../secreto.txt',
            'tamano' => 10,
            'tipo' => 'text/plain',
            'sha256' => str_repeat('c', 64),
        ]]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_extension_no_permitida(): void
    {
        $this->crearOperadora();
        $meta = $this->crearArchivo('programa.exe', "MZ binario\n");

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$meta]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_contenido_peligroso_aunque_la_extension_sea_txt(): void
    {
        $this->crearOperadora();
        $meta = $this->crearArchivo('factura.txt', 'MZ'.str_repeat("\x00", 200));

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$meta]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_tipo_que_no_coincide_con_el_contenido(): void
    {
        $this->crearOperadora();
        $meta = $this->crearArchivo('carta.txt', "Solo texto\n");
        $meta['tipo'] = 'application/pdf';

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$meta]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_archivo_mayor_al_limite(): void
    {
        $this->crearOperadora();
        config(['radicacion.archivos.max_bytes' => 10]);
        $meta = $this->crearArchivo('grande.txt', str_repeat('x', 50));

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$meta]]));

        $respuesta->assertStatus(422);
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_rechaza_suma_de_archivos_mayor_al_limite_por_envio(): void
    {
        $this->crearOperadora();
        config(['radicacion.archivos.max_total_bytes' => 2 * 1024 * 1024]);

        $primero = $this->crearArchivo('uno.txt', str_repeat('a', 1300 * 1024));
        $segundo = $this->crearArchivo('dos.txt', str_repeat('b', 1300 * 1024));

        $respuesta = $this->postFirmado($this->payload(['archivos' => [$primero, $segundo]]));

        $respuesta->assertStatus(422);
        $respuesta->assertJsonPath('errores.archivos.0', 'La suma de los archivos supera el límite de 2 MB por envío.');
        $this->assertDatabaseCount('radicaciones', 0);
    }

    public function test_idempotencia_no_duplica_archivos_ni_los_vuelve_a_mover(): void
    {
        Notification::fake();
        $this->crearOperadora();
        $meta = $this->crearArchivo('demanda.txt');
        $payload = $this->payload(['identificador_envio' => 'dup-archivo', 'archivos' => [$meta]]);

        $this->postFirmado($payload)->assertStatus(201);
        $this->postFirmado($payload)->assertStatus(200);

        $this->assertDatabaseCount('radicaciones', 1);
        $this->assertDatabaseCount('radicacion_archivos', 1);
    }

    public function test_administrador_descarga_el_archivo(): void
    {
        Notification::fake();
        $this->crearOperadora();
        [$radicacion, $archivo, $contenido] = $this->crearRadicacionConArchivo('gestion');

        $respuesta = $this->actingAs($this->administrador)
            ->get(route('gestion_radicaciones.archivos.descargar', [$radicacion, $archivo]));

        $respuesta->assertOk();
        $respuesta->assertDownload('demanda-gestion.txt');
        $this->assertSame($contenido, $respuesta->streamedContent());
    }

    public function test_titular_descarga_su_archivo_y_otro_usuario_recibe_404(): void
    {
        Notification::fake();
        $this->crearOperadora();
        [$radicacion, $archivo, $contenido] = $this->crearRadicacionConArchivo('titular');

        $titular = User::factory()->sinCambioObligatorio()->create([
            'nombre' => 'Titular Archivos',
            'correo' => 'persona-titular@archivos.prueba',
            'correo_acceso' => 'persona-titular@archivos.prueba',
            'cedula' => '1234500001',
            'rol_id' => $this->rolUsuario->id,
            'firma_id' => $radicacion->firma_id,
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($titular);

        $respuesta = $this->actingAs($titular)
            ->get(route('radicaciones.archivos.descargar', [$radicacion, $archivo]));
        $respuesta->assertOk();
        $this->assertSame($contenido, $respuesta->streamedContent());

        $otro = User::factory()->sinCambioObligatorio()->create([
            'nombre' => 'Otro Usuario',
            'correo' => 'otro@archivos.prueba',
            'cedula' => '1234500000',
            'rol_id' => $this->rolUsuario->id,
        ]);
        app(PermisosService::class)->copiarPermisosDeRol($otro);

        $this->actingAs($otro)
            ->get(route('radicaciones.archivos.descargar', [$radicacion, $archivo]))
            ->assertStatus(404);
    }

    public function test_archivo_de_otra_radicacion_responde_404(): void
    {
        Notification::fake();
        $this->crearOperadora();
        [$primera, $archivoPrimera] = $this->crearRadicacionConArchivo('uno');
        [$segunda] = $this->crearRadicacionConArchivo('dos');

        $this->actingAs($this->administrador)
            ->get(route('gestion_radicaciones.archivos.descargar', [$segunda, $archivoPrimera]))
            ->assertStatus(404);
    }

    public function test_operador_no_puede_descargar_desde_gestion(): void
    {
        Notification::fake();
        $operadora = $this->crearOperadora();
        [$radicacion, $archivo] = $this->crearRadicacionConArchivo('permiso');

        $this->actingAs($operadora)
            ->get(route('gestion_radicaciones.archivos.descargar', [$radicacion, $archivo]))
            ->assertStatus(403);
    }
}
