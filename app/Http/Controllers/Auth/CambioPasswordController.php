<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CambiarPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CambioPasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.cambiar-password');
    }

    public function update(CambiarPasswordRequest $request): RedirectResponse
    {
        $usuario = $request->user();

        $usuario->forceFill([
            'password' => Hash::make($request->string('password')->toString()),
            'debe_cambiar_password' => false,
        ])->save();

        return redirect()->intended(LoginController::rutaDestinoPostLogin())
            ->with('estado', 'Tu contraseña fue actualizada correctamente.');
    }
}
