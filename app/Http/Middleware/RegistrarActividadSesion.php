<?php

namespace App\Http\Middleware;

use App\Services\SesionAccesoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegistrarActividadSesion
{
    public function __construct(protected SesionAccesoService $sesiones)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario) {
            $this->sesiones->registrarActividad($usuario, $request);
        }

        return $next($request);
    }
}
