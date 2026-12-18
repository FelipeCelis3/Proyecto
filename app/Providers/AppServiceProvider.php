<?php

namespace App\Providers;

use App\Auth\PasswordBrokerManagerCorreo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('auth.password', function ($app) {
            return new PasswordBrokerManagerCorreo($app);
        });

        $this->app->bind('auth.password.broker', function ($app) {
            return $app->make('auth.password')->broker();
        });
    }

    public function boot(): void
    {
        Blade::if('puede', function (string $modulo, string $accion): bool {
            $usuario = auth()->user();

            return $usuario ? $usuario->tienePermiso($modulo, $accion) : false;
        });

        RateLimiter::for('radicaciones-recepcion', function (Request $request) {
            $max = max(1, (int) config('radicacion.max_intentos_por_minuto', 30));

            return Limit::perMinute($max)->by($request->ip() ?: 'sin-ip');
        });
    }
}
