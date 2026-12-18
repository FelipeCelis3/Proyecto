<?php

namespace Tests\Feature\Radicaciones;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FirmasApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ruta_publica_de_firmas_ya_no_existe(): void
    {
        $this->assertFalse(Route::has('api.radicaciones.firmas'));

        $this->getJson('/api/radicaciones/firmas')->assertNotFound();

        $this->getJson('/api/radicaciones/firmas', [
            'X-Radicacion-Firma' => 'sha256='.hash_hmac('sha256', '/api/radicaciones/firmas', 'cualquier-secreto'),
        ])->assertNotFound();
    }
}
