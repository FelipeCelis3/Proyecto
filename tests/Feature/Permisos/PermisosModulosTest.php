<?php

namespace Tests\Feature\Permisos;

use App\Models\Firma;
use App\Models\Modulo;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use App\Services\PermisosService;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PermisosModulosTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolAdministrador;
    protected Role $rolProgramador;
    protected Role $rolOperador;
    protected Role $rolUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);
        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true],
            ['slug' => 'firmas', 'nombre' => 'Firmas', 'activo' => true, 'acciones' => ['ver', 'crear', 'editar']],
            ['slug' => 'festivos', 'nombre' => 'Festivos', 'activo' => true, 'acciones' => ['ver', 'crear', 'borrar']],
            ['slug' => 'historial_accesos', 'nombre' => 'Historial de accesos', 'activo' => true, 'acciones' => ['ver']],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);
    }

    protected function crearUsuario(Role $rol, string $correo, string $cedula): User
    {
        return User::factory()->sinCambioObligatorio()->create([
            'nombre' => 'Usuario '.$rol->slug,
            'correo' => $correo,
            'cedula' => $cedula,
            'rol_id' => $rol->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
        ]);
    }

    /** @return array<int,int> */
    protected function permisosDe(string $modulo, array $acciones): array
    {
        return Modulo::query()->where('slug', $modulo)->firstOrFail()
            ->permisos()->whereIn('accion', $acciones)->pluck('id')->all();
    }

    public function test_permiso_de_ver_no_habilita_crear_ni_editar_firmas(): void
    {
        $admin = $this->crearUsuario($this->rolAdministrador, 'admin@permisos.prueba', '7300000001');
        app(PermisosService::class)->sincronizarPermisosUsuario($admin, $this->permisosDe('firmas', ['ver']));
        $admin = $admin->fresh();

        $firma = Firma::query()->create([
            'nombre' => 'Firma Existente',
            'nombre_normalizado' => app(FirmaService::class)->normalizar('Firma Existente'),
            'operador_id' => $this->crearUsuario($this->rolOperador, 'op@permisos.prueba', '2000000001', )->id,
            'activa' => true,
        ]);

        $this->actingAs($admin)->get(route('firmas.index'))->assertOk();
        $this->actingAs($admin)->get(route('firmas.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('firmas.store'), ['nombre' => 'Otra firma'])->assertForbidden();
        $this->actingAs($admin)->put(route('firmas.update', $firma), ['nombre' => 'Cambiada'])->assertForbidden();
        $this->actingAs($admin)->post(route('firmas.desactivar', $firma))->assertForbidden();

        $firma->refresh();
        $this->assertSame('Firma Existente', $firma->nombre);
        $this->assertTrue($firma->activa);
    }

    public function test_permiso_de_crear_permite_crear_pero_no_editar_firmas(): void
    {
        $admin = $this->crearUsuario($this->rolAdministrador, 'admin2@permisos.prueba', '7300000002');
        app(PermisosService::class)->sincronizarPermisosUsuario($admin, $this->permisosDe('firmas', ['ver', 'crear']));
        $admin = $admin->fresh();

        $operadora = $this->crearUsuario($this->rolOperador, 'op2@permisos.prueba', '2000000002');

        $this->actingAs($admin)
            ->post(route('firmas.store'), ['nombre' => 'Firma Creada', 'operador_id' => $operadora->id])
            ->assertRedirect(route('firmas.index'));

        $firma = Firma::query()->where('nombre', 'Firma Creada')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('firmas.update', $firma), ['nombre' => 'No permitido'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('firmas.desactivar', $firma))
            ->assertForbidden();
    }

    public function test_festivos_sigue_siendo_exclusivo_del_programador_aunque_tenga_el_permiso(): void
    {
        $admin = $this->crearUsuario($this->rolAdministrador, 'admin3@permisos.prueba', '7300000003');
        app(PermisosService::class)->sincronizarPermisosUsuario($admin, $this->permisosDe('festivos', ['ver', 'crear', 'borrar']));
        $admin = $admin->fresh();

        $this->actingAs($admin)->get(route('festivos.index'))->assertForbidden();

        $programador = $this->crearUsuario($this->rolProgramador, 'prog@permisos.prueba', '7300000004');
        $this->actingAs($programador)->get(route('festivos.index'))->assertOk();
    }

    public function test_historial_de_accesos_requiere_permiso_de_ver(): void
    {
        $admin = $this->crearUsuario($this->rolAdministrador, 'admin4@permisos.prueba', '7300000005');
        app(PermisosService::class)->sincronizarPermisosUsuario($admin, $this->permisosDe('firmas', ['ver']));
        $admin = $admin->fresh();

        $this->actingAs($admin)->get(route('historial_accesos.index'))->assertForbidden();

        app(PermisosService::class)->sincronizarPermisosUsuario(
            $admin,
            $this->permisosDe('historial_accesos', ['ver'])
        );
        $admin->limpiarCachePermisos();

        $this->actingAs($admin)->get(route('historial_accesos.index'))->assertOk();
    }
}
