<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoRutasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
    }

    public function test_ruta_privada_sin_sesion_redirige_al_login(): void
    {
        $this->get(route('inicio'))->assertRedirect(route('login'));
    }

    public function test_raiz_con_sesion_activa_redirige_segun_rol(): void
    {
        $usuario = User::factory()->sinCambioObligatorio()->create();

        $this->actingAs($usuario);

        $this->get('/')->assertRedirect(route('radicaciones.index'));
    }
}
