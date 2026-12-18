<?php

namespace Tests\Feature;

use App\Mail\NuevaRadicacionCentroMail;
use App\Models\Radicacion;
use App\Models\RadicacionArchivo;
use App\Models\User;
use App\Services\RadicacionArchivoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CorreoCentroAdjuntosTest extends TestCase
{
    use RefreshDatabase;

    protected function crearRadicacionConArchivo(int $tamano): Radicacion
    {
        $usuario = User::factory()->create();
        $radicacion = Radicacion::query()->create([
            'numero' => 'RAD-ADJ-000001',
            'usuario_id' => $usuario->id,
            'estado' => Radicacion::ESTADO_EN_PROCESO,
            'titular_nombre' => 'Titular Prueba',
            'titular_cedula' => '9000000001',
            'titular_correo' => 'titular@prueba.co',
            'valor_total' => 0,
            'total_pagado' => 0,
            'datos_formulario' => [],
            'identificador_envio' => 'adj-000001',
        ]);

        $ruta = 'radicaciones/'.$radicacion->id.'/soporte.pdf';
        Storage::disk(RadicacionArchivoService::DISCO)->put($ruta, '%PDF-1.4 soporte');
        RadicacionArchivo::query()->create([
            'radicacion_id' => $radicacion->id,
            'nombre_original' => 'soporte.pdf',
            'nombre_almacenado' => 'soporte.pdf',
            'ruta' => $ruta,
            'tamano' => $tamano,
            'mime' => 'application/pdf',
            'hash_sha256' => hash('sha256', '%PDF-1.4 soporte'),
        ]);

        return $radicacion->refresh();
    }

    protected function correo(Radicacion $radicacion): NuevaRadicacionCentroMail
    {
        return new NuevaRadicacionCentroMail(
            $radicacion,
            'Titular Prueba',
            '9000000001',
            'titular@prueba.co',
            'Insolvencia',
            '—',
            'Firma Prueba',
            'Por asignar',
            '2026-12-14 10:00:00',
            '127.0.0.1',
            [],
        );
    }

    public function test_correo_al_centro_adjunta_los_archivos_de_la_radicacion(): void
    {
        Storage::fake(RadicacionArchivoService::DISCO);
        $radicacion = $this->crearRadicacionConArchivo(14);

        $mailable = $this->correo($radicacion);

        $this->assertTrue($mailable->adjuntosIncluidos);
        $adjuntos = $mailable->attachments();
        $this->assertCount(1, $adjuntos);
        $this->assertSame('soporte.pdf', $adjuntos[0]->as);
    }

    public function test_si_superan_el_limite_total_no_se_adjunta_nada(): void
    {
        Storage::fake(RadicacionArchivoService::DISCO);
        config(['radicacion.correo_centro_max_adjuntos_mb' => 1]);
        $radicacion = $this->crearRadicacionConArchivo(2 * 1024 * 1024);

        $mailable = $this->correo($radicacion);

        $this->assertFalse($mailable->adjuntosIncluidos);
        $this->assertCount(0, $mailable->attachments());
    }
}
