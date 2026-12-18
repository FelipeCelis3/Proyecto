<?php

namespace App\Http\Controllers\Radicaciones;

use App\Http\Controllers\Controller;
use App\Models\Radicacion;
use App\Models\RadicacionArchivo;
use App\Services\RadicacionArchivoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchivoRadicacionController extends Controller
{
    public function gestion(Radicacion $radicacion, RadicacionArchivo $archivo): StreamedResponse
    {
        $this->asegurarPertenencia($radicacion, $archivo);

        return $this->descargar($archivo);
    }

    public function usuario(Request $request, Radicacion $radicacion, RadicacionArchivo $archivo): StreamedResponse
    {
        $firmaUsuario = $request->user()->firma_id;
        if ($firmaUsuario === null || (int) $radicacion->firma_id !== (int) $firmaUsuario) {
            abort(404);
        }

        $this->asegurarPertenencia($radicacion, $archivo);

        return $this->descargar($archivo);
    }

    public function misCasos(Request $request, Radicacion $radicacion, RadicacionArchivo $archivo): StreamedResponse
    {
        if ((int) $radicacion->operador_id !== (int) $request->user()->id) {
            abort(404);
        }

        $this->asegurarPertenencia($radicacion, $archivo);

        return $this->descargar($archivo);
    }

    private function asegurarPertenencia(Radicacion $radicacion, RadicacionArchivo $archivo): void
    {
        if ((int) $archivo->radicacion_id !== (int) $radicacion->id) {
            abort(404);
        }
    }

    private function descargar(RadicacionArchivo $archivo): StreamedResponse
    {
        $disco = Storage::disk(RadicacionArchivoService::DISCO);

        if (! $disco->exists($archivo->ruta)) {
            abort(404);
        }

        return $disco->download($archivo->ruta, $archivo->nombre_original, [
            'Content-Type' => $archivo->mime !== '' ? $archivo->mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
