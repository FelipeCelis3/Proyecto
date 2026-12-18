<?php

namespace Tests\Unit;

use App\Models\Radicacion;
use Tests\TestCase;

class EtiquetasRadicacionTest extends TestCase
{
    public function test_tipo_de_proceso_muestra_la_etiqueta_con_tildes(): void
    {
        $radicacion = new Radicacion(['tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL]);

        $this->assertSame('Conciliación extrajudicial', $radicacion->etiquetaTipoProceso());
    }

    public function test_el_area_solo_se_muestra_en_conciliacion_extrajudicial(): void
    {
        $conciliacion = new Radicacion([
            'tipo_proceso' => Radicacion::TIPO_CONCILIACION_EXTRAJUDICIAL,
            'area' => 'laboral',
        ]);
        $this->assertSame('Laboral', $conciliacion->etiquetaArea());

        $insolvencia = new Radicacion([
            'tipo_proceso' => Radicacion::TIPO_INSOLVENCIA_PERSONA_NATURAL,
            'area' => null,
        ]);
        $this->assertNull($insolvencia->etiquetaArea());
    }
}
