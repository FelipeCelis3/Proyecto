<?php

namespace Tests\Feature\Festivos;

use App\Models\Festivo;
use App\Models\Role;
use App\Models\User;
use App\Services\FestivoService;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GestionFestivosTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolProgramador;
    protected Role $rolAdministrador;
    protected User $programador;
    protected User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);
        $this->rolAdministrador = Role::query()->create(['nombre' => 'Administrador', 'slug' => 'administrador']);

        config(['modulos' => [
            ['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true],
            ['slug' => 'festivos', 'nombre' => 'Festivos', 'activo' => true, 'acciones' => ['ver', 'crear', 'borrar']],
        ]]);

        $this->seed(ModuloPermisoSeeder::class);

        $this->programador = $this->crearUsuario($this->rolProgramador, 'prog@festivos.prueba', '7100000001');
        $this->administrador = $this->crearUsuario($this->rolAdministrador, 'admin@festivos.prueba', '7100000002');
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

    public function test_solo_el_programador_entra_a_festivos(): void
    {
        $this->actingAs($this->programador)->get(route('festivos.index'))->assertOk();

        $this->actingAs($this->administrador)->get(route('festivos.index'))->assertForbidden();
        $this->actingAs($this->administrador)->get(route('festivos.previsualizar'))->assertForbidden();
        $this->actingAs($this->administrador)->post(route('festivos.guardar'), ['anio' => 2026])->assertForbidden();
    }

    public function test_previsualizar_muestra_los_festivos_sin_guardarlos(): void
    {
        $respuesta = $this->actingAs($this->programador)
            ->get(route('festivos.previsualizar', ['anio' => 2026]));

        $respuesta->assertOk();
        $respuesta->assertSee('Festivos de Colombia');
        $respuesta->assertSee('Año Nuevo');
        $respuesta->assertSee('Jueves Santo');
        $respuesta->assertSee('Confirmar y guardar');
        $respuesta->assertViewHas('generados', fn ($generados) => count($generados) === 18);

        $this->assertDatabaseCount('festivos', 0);
    }

    public function test_guardar_festivos_los_persiste_y_registra_actividad(): void
    {
        $respuesta = $this->actingAs($this->programador)
            ->post(route('festivos.guardar'), ['anio' => 2026]);

        $respuesta->assertRedirect(route('festivos.index', ['anio' => 2026]));
        $respuesta->assertSessionHas('estado');
        $this->assertDatabaseCount('festivos', 18);

        $this->assertDatabaseHas('festivos', [
            'fecha' => '2026-01-01',
            'nombre' => 'Año Nuevo',
        ]);
        $this->assertDatabaseHas('festivos', [
            'fecha' => '2026-04-02',
            'nombre' => 'Jueves Santo',
        ]);
        $this->assertDatabaseHas('registro_actividad', [
            'usuario_que_actua_id' => $this->programador->id,
            'accion' => 'festivos.generados',
        ]);

        $this->actingAs($this->programador)
            ->get(route('festivos.index', ['anio' => 2026]))
            ->assertOk()
            ->assertSee('Año Nuevo')
            ->assertSee('Jueves Santo');
    }

    public function test_guardar_dos_veces_actualiza_sin_duplicar(): void
    {
        $this->actingAs($this->programador)->post(route('festivos.guardar'), ['anio' => 2026]);
        $this->actingAs($this->programador)->post(route('festivos.guardar'), ['anio' => 2026]);

        $this->assertDatabaseCount('festivos', 18);
        $this->assertSame(1, Festivo::query()->whereDate('fecha', '2026-01-01')->count());
    }

    public function test_valida_el_anio_al_generar(): void
    {
        $this->actingAs($this->programador)
            ->get(route('festivos.previsualizar', ['anio' => 1999]))
            ->assertSessionHasErrors('anio');

        $this->actingAs($this->programador)
            ->post(route('festivos.guardar'), ['anio' => 2101])
            ->assertSessionHasErrors('anio');

        $this->assertDatabaseCount('festivos', 0);
    }

    public function test_servicio_calcula_festivos_trasladables_y_dias_habiles(): void
    {
        $servicio = app(FestivoService::class);
        $generados = $servicio->generarColombia(2026);
        $porFecha = collect($generados)->keyBy('fecha');

        // Reyes Magos (6 de enero, martes) se traslada al lunes 12.
        $this->assertSame('Día de los Reyes Magos', $porFecha->get('2026-01-12')['nombre'] ?? null);
        $this->assertSame('Viernes Santo', $porFecha->get('2026-04-03')['nombre'] ?? null);

        // esHabil consulta los festivos guardados, así que primero se persisten.
        $servicio->guardarGenerados(2026);

        $this->assertFalse($servicio->esHabil(Carbon::parse('2026-01-01')));
        $this->assertFalse($servicio->esHabil(Carbon::parse('2026-01-03')));
        $this->assertTrue($servicio->esHabil(Carbon::parse('2026-01-05')));

        $this->assertSame(1, $servicio->diasHabilesEntre(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-01-03')
        ));
    }
}
