<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Firma;
use Illuminate\Http\JsonResponse;

class FirmasRadicacionController extends Controller
{
    public function index(): JsonResponse
    {
        $firmas = Firma::query()
            ->where('activa', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return response()->json([
            'firmas' => $firmas,
        ]);
    }
}
