<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDebeCambiarPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && $usuario->debe_cambiar_password) {
            if (! $request->routeIs('password.cambio.form', 'password.cambio.actualizar', 'logout')) {
                return redirect()->route('password.cambio.form');
            }
        }

        return $next($request);
    }
}
