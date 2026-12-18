<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida la firma HMAC de una petición GET usando el mismo secreto del
 * webhook de recepción. La cadena firmada es la ruta solicitada con query
 * string (por ejemplo: /api/radicaciones/firmas).
 */
class ValidarFirmaRadicacionGet
{
    public function handle(Request $request, Closure $next): Response
    {
        $ipsPermitidas = config('radicacion.ips_permitidas', []);
        if (! empty($ipsPermitidas)) {
            $ip = (string) $request->ip();
            if (! in_array($ip, $ipsPermitidas, true)) {
                return response()->json(['mensaje' => 'No autorizado.'], 403);
            }
        }

        $secreto = (string) config('radicacion.webhook_secret', '');
        $header = (string) config('radicacion.webhook_header', 'X-Radicacion-Firma');
        $firmaRecibida = trim((string) $request->header($header, ''));

        if ($secreto === '' || $firmaRecibida === '') {
            return response()->json(['mensaje' => 'Firma inválida.'], 401);
        }

        if (str_starts_with($firmaRecibida, 'sha256=')) {
            $firmaRecibida = substr($firmaRecibida, 7);
        }

        $cadena = $request->getRequestUri();
        $esperada = hash_hmac('sha256', $cadena, $secreto);

        if (! hash_equals($esperada, $firmaRecibida)) {
            return response()->json(['mensaje' => 'Firma inválida.'], 401);
        }

        return $next($request);
    }
}
