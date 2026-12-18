<?php

namespace Tests\Feature\Auth;

use App\Models\Firma;
use App\Models\Role;
use App\Models\User;
use App\Services\FirmaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CambioPasswordObligatorioTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
    }

    protected function crearCliente(string $correo, string $firmaNombre): User
    {
        $usuario = User::factory()->create([
            'correo' => $correo,
            'rol_id' => $this->rolUsuario->id,
            'activo' => true,
            'password' => Hash::make('Temporal123'),
            'debe_cambiar_password' => true,
        ]);

        $firma = Firma::query()->create([
            'nombre' => $firmaNombre,
            'nombre_normalizado' => app(FirmaService::class)->normalizar($firmaNombre),
            'operador_id' => null,
            'activa' => true,
            'verificada_en' => now(),
        ]);

        $usuario->forceFill(['firma_id' => $firma->id])->save();

        return $usuario;
    }

    public function test_usuario_con_cambio_obligatorio_es_redirigido_y_no_accede_a_otras_rutas(): void
    {
        $usuario = $this->crearCliente('nuevo@centro.prueba', 'Firma Nueva');

        $this->post(route('login.store'), [
            'identificador' => 'Firma Nueva',
            'password' => 'Temporal123',
        ])->assertRedirect(route('radicaciones.index'));

        $this->actingAs($usuario->fresh());

        $this->get(route('radicaciones.index'))->assertRedirect(route('password.cambio.form'));
        $this->get(route('password.cambio.form'))->assertOk();
    }

    public function test_al_cambiar_password_se_permite_acceder_a_inicio(): void
    {
        $usuario = User::factory()->create([
            'correo' => 'nuevo@centro.prueba',
            'rol_id' => $this->rolUsuario->id,
            'password' => Hash::make('Temporal123'),
            'debe_cambiar_password' => true,
        ]);

        $this->actingAs($usuario);

        $respuesta = $this->post(route('password.cambio.actualizar'), [
            'password_actual' => 'Temporal123',
            'password' => 'NuevaClave1',
            'password_confirmation' => 'NuevaClave1',
        ]);

        $respuesta->assertRedirect(route('radicaciones.index'));
        $this->assertFalse($usuario->fresh()->debe_cambiar_password);

        $modulo = \App\Models\Modulo::query()->create(['slug' => 'radicaciones', 'nombre' => 'Radicaciones', 'activo' => true]);
        $permiso = \App\Models\Permiso::query()->create(['modulo_id' => $modulo->id, 'accion' => 'ver']);
        $usuario->permisos()->syncWithoutDetaching([$permiso->id]);
        $usuario->limpiarCachePermisos();

        $this->get(route('radicaciones.index'))->assertOk();
    }
}
