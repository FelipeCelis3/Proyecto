<?php

namespace Tests\Feature\Usuarios;

use App\Models\Firma;
use App\Models\Modulo;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ModuloPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CuentaClienteFirmaTest extends TestCase
{
    use RefreshDatabase;

    protected Role $rolProgramador;
    protected Role $rolUsuario;
    protected Role $rolOperador;
    protected User $programador;
    protected int $cedula = 7300000000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolUsuario = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $this->rolOperador = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $this->rolProgramador = Role::query()->create(['nombre' => 'Programador', 'slug' => 'programador']);

        config(['modulos' => [['slug' => 'usuarios', 'nombre' => 'Usuarios', 'activo' => true]]]);
        $this->seed(ModuloPermisoSeeder::class);

        $this->programador = User::factory()->sinCambioObligatorio()->create([
            'rol_id' => $this->rolProgramador->id,
            'cedula' => (string) $this->cedula++,
            'password' => Hash::make('Temporal123'),
        ]);
    }

    protected function firma(string $nombre): Firma
    {
        return Firma::query()->create([
            'nombre' => $nombre,
            'nombre_normalizado' => mb_strtolower($nombre),
            'operador_id' => null,
            'activa' => true,
        ]);
    }

    /** @return array<string,mixed> */
    protected function datosCliente(array $override = []): array
    {
        return array_merge([
            'nombre' => 'Cliente Prueba',
            'cedula' => (string) $this->cedula++,
            'correo' => 'contacto@cliente.prueba',
            'rol_id' => $this->rolUsuario->id,
            'firma_id' => null,
            'correo_acceso' => null,
        ], $override);
    }

    public function test_crear_cliente_asigna_firma_y_correo_de_acceso(): void
    {
        $firma = $this->firma('Firma Cliente Nuevo');

        $this->actingAs($this->programador)
            ->post(route('usuarios.store'), $this->datosCliente([
                'firma_id' => $firma->id,
                'correo_acceso' => '  ACCESO@Cliente.prueba ',
            ]))
            ->assertSessionHasNoErrors();

        $cliente = User::query()->where('firma_id', $firma->id)->firstOrFail();
        $this->assertSame('acceso@cliente.prueba', $cliente->correo_acceso);
        $this->assertTrue((bool) $cliente->debe_cambiar_password);
    }

    public function test_cliente_sin_firma_se_rechaza(): void
    {
        $this->actingAs($this->programador)
            ->post(route('usuarios.store'), $this->datosCliente())
            ->assertSessionHasErrors('firma_id');

        $this->assertSame(0, User::query()->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))->count());
    }

    public function test_firma_con_cuenta_ya_asignada_se_rechaza(): void
    {
        $firma = $this->firma('Firma Ocupada');
        User::factory()->sinCambioObligatorio()->create([
            'rol_id' => $this->rolUsuario->id,
            'firma_id' => $firma->id,
            'cedula' => (string) $this->cedula++,
        ]);

        $this->actingAs($this->programador)
            ->post(route('usuarios.store'), $this->datosCliente(['firma_id' => $firma->id]))
            ->assertSessionHasErrors('firma_id');
    }

    public function test_correo_de_acceso_del_personal_se_rechaza(): void
    {
        $firma = $this->firma('Firma Correo Personal');
        User::factory()->sinCambioObligatorio()->create([
            'rol_id' => $this->rolOperador->id,
            'correo' => 'operadora@centro.prueba',
            'cedula' => (string) $this->cedula++,
        ]);

        $this->actingAs($this->programador)
            ->post(route('usuarios.store'), $this->datosCliente([
                'firma_id' => $firma->id,
                'correo_acceso' => 'operadora@centro.prueba',
            ]))
            ->assertSessionHasErrors('correo_acceso');
    }

    public function test_correo_de_acceso_repetido_entre_clientes_se_rechaza(): void
    {
        $primera = $this->firma('Firma Uno Acceso');
        $segunda = $this->firma('Firma Dos Acceso');
        User::factory()->sinCambioObligatorio()->create([
            'rol_id' => $this->rolUsuario->id,
            'firma_id' => $primera->id,
            'correo_acceso' => 'repetido@cliente.prueba',
            'cedula' => (string) $this->cedula++,
        ]);

        $this->actingAs($this->programador)
            ->post(route('usuarios.store'), $this->datosCliente([
                'firma_id' => $segunda->id,
                'correo_acceso' => 'repetido@cliente.prueba',
            ]))
            ->assertSessionHasErrors('correo_acceso');
    }

    public function test_correo_de_contacto_no_cuenta_como_correo_de_acceso(): void
    {
        $firma = $this->firma('Firma Solo Contacto');

        $this->actingAs($this->programador)
            ->post(route('usuarios.store'), $this->datosCliente([
                'firma_id' => $firma->id,
                'correo' => 'compartido@contacto.prueba',
                'correo_acceso' => null,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull(User::query()->where('firma_id', $firma->id)->firstOrFail()->correo_acceso);
    }
}
