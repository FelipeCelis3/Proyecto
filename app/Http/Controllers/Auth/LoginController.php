<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\SesionAccesoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(protected SesionAccesoService $sesiones)
    {
    }

    /**
     * Ruta de destino tras iniciar sesión, según el rol.
     */
    public static function rutaDestinoPostLogin(?\App\Models\User $usuario = null): string
    {
        $usuario ??= auth()->user();

        return match ($usuario?->rol?->slug) {
            'usuario' => route('radicaciones.index'),
            'programador' => route('usuarios.index'),
            default => route('inicio'),
        };
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $request->user()->registrarUltimoAcceso();
        // El personal mantiene una sola sesión activa; las cuentas de firma
        // permiten varias sesiones simultáneas.
        $reemplazar = ! $request->user()->tieneRol('usuario');
        $this->sesiones->registrarInicio($request->user(), $request, $reemplazar);

        return redirect()->intended(self::rutaDestinoPostLogin());
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($request->user()) {
            $this->sesiones->cerrar($request->user(), $request);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
