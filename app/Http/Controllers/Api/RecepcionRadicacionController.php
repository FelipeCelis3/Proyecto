<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RadicacionRecepcionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RecepcionRadicacionRequest;
use App\Services\RadicacionRecepcionService;
use Illuminate\Http\JsonResponse;

class RecepcionRadicacionController extends Controller
{
    public function __construct(protected RadicacionRecepcionService $recepcionService)
    {
    }

    public function store(RecepcionRadicacionRequest $request): JsonResponse
    {
        try {
            $resultado = $this->recepcionService->recibir($request->all());
        } catch (RadicacionRecepcionException $e) {
            $cuerpo = ['mensaje' => $e->getMessage()];
            if (! empty($e->errores)) {
                $cuerpo['errores'] = $e->errores;
            }
            if ($e->motivo !== null) {
                $cuerpo['motivo'] = $e->motivo;
            }
            if (! empty($e->detalle)) {
                $cuerpo['detalle'] = $e->detalle;
            }

            return response()->json($cuerpo, $e->status);
        }

        $radicacion = $resultado['radicacion'];
        $creada = (bool) $resultado['creada'];

        return response()->json([
            'mensaje' => $creada ? 'Radicación creada correctamente.' : 'La radicación ya fue recibida anteriormente.',
            'radicacion' => [
                'numero' => $radicacion->numero,
                'estado' => $radicacion->estado,
                'identificador_envio' => $radicacion->identificador_envio,
            ],
        ], $creada ? 201 : 200);
    }
}
