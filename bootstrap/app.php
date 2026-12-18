<?php

use App\Http\Controllers\RadicacionPublicaController;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', \App\Http\Middleware\RegistrarActividadSesion::class);

        $middleware->alias([
            'password.cambio' => \App\Http\Middleware\EnsureDebeCambiarPassword::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'usuario.activo' => \App\Http\Middleware\EnsureUsuarioActivo::class,
            'permiso' => \App\Http\Middleware\EnsurePermiso::class,
            'firma.radicacion' => \App\Http\Middleware\ValidarFirmaRadicacion::class,
            'firma.radicacion.get' => \App\Http\Middleware\ValidarFirmaRadicacionGet::class,
            'solo.programador' => \App\Http\Middleware\EnsureProgramador::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $mensaje = RadicacionPublicaController::MENSAJE_POST_SIZE;

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'errores' => ['archivos' => [$mensaje]],
                ], 413);
            }

            if ($request->is('radicacion') || $request->routeIs('radicacion.publica.store')) {
                return redirect()->route('radicacion.publica.create', ['error' => 'post_size']);
            }

            return redirect()->back()->with('estado', $mensaje);
        });
    })->create();
