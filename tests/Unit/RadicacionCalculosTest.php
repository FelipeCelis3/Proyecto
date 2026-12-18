<?php

namespace Tests\Unit;

use App\Models\Pago;
use App\Models\Radicacion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RadicacionCalculosTest extends TestCase
{
    use RefreshDatabase;

    protected function crearRadicacion(array $attrs = []): Radicacion
    {
        $rolU = Role::query()->create(['nombre' => 'Usuario', 'slug' => 'usuario']);
        $rolO = Role::query()->create(['nombre' => 'Operador', 'slug' => 'operador']);
        $u = User::factory()->create(['rol_id' => $rolU->id, 'correo' => 'u@c.com', 'cedula' => '1000000001']);
        $o = User::factory()->create(['rol_id' => $rolO->id, 'correo' => 'o@c.com', 'cedula' => '2000000001', 'orden' => 1]);

        return Radicacion::query()->create(array_merge([
            'numero' => 'RAD-2026-000001',
            'usuario_id' => $u->id,
            'operador_id' => $o->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'datos_formulario' => [],
            'identificador_envio' => 'env-x',
        ], $attrs));
    }

    public function test_calculos_con_pagos_y_ajustes(): void
    {
        $rad = $this->crearRadicacion(['valor_total' => 100000.00]);
        $reg = User::query()->where('correo', 'o@c.com')->first();

        Pago::query()->create(['radicacion_id' => $rad->id, 'monto' => 30000, 'tipo' => Pago::TIPO_PAGO, 'fecha' => '2026-01-01', 'registrado_por' => $reg->id]);
        Pago::query()->create(['radicacion_id' => $rad->id, 'monto' => 20000, 'tipo' => Pago::TIPO_PAGO, 'fecha' => '2026-01-02', 'registrado_por' => $reg->id]);
        Pago::query()->create(['radicacion_id' => $rad->id, 'monto' => -5000, 'tipo' => Pago::TIPO_AJUSTE, 'fecha' => '2026-01-03', 'registrado_por' => $reg->id]);

        $rad->refresh();
        $this->assertEquals(45000.0, $rad->totalPagado());
        $this->assertEquals(55000.0, $rad->saldo());
        $this->assertEquals(45.0, $rad->porcentajePago());
        $this->assertEquals('Pendiente', $rad->estadoPago());
        $this->assertFalse($rad->pagoAprobado());
    }

    public function test_estado_pagado_y_tope_100(): void
    {
        $rad = $this->crearRadicacion(['valor_total' => 50000.00]);
        $reg = User::query()->where('correo', 'o@c.com')->first();
        Pago::query()->create(['radicacion_id' => $rad->id, 'monto' => 50000, 'tipo' => Pago::TIPO_PAGO, 'fecha' => '2026-01-01', 'registrado_por' => $reg->id]);

        $rad->refresh();
        $this->assertEquals(0.0, $rad->saldo());
        $this->assertEquals(100.0, $rad->porcentajePago());
        $this->assertEquals('Pagado', $rad->estadoPago());
        $this->assertTrue($rad->pagoAprobado());
    }

    public function test_valor_total_nulo_da_por_definir(): void
    {
        $rad = $this->crearRadicacion(['valor_total' => null]);
        $this->assertNull($rad->saldo());
        $this->assertNull($rad->porcentajePago());
        $this->assertEquals('Por definir', $rad->estadoPago());
        $this->assertFalse($rad->pagoAprobado());
    }

    public function test_saldo_nunca_negativo(): void
    {
        $rad = $this->crearRadicacion(['valor_total' => 10000.00]);
        $reg = User::query()->where('correo', 'o@c.com')->first();
        Pago::query()->create(['radicacion_id' => $rad->id, 'monto' => 15000, 'tipo' => Pago::TIPO_AJUSTE, 'fecha' => '2026-01-01', 'registrado_por' => $reg->id]);

        $rad->refresh();
        $this->assertEquals(0.0, $rad->saldo());
        $this->assertEquals(100.0, $rad->porcentajePago());
        $this->assertEquals('Pagado', $rad->estadoPago());
    }
}
