<?php

namespace App\Http\Requests\Auth;

use App\Models\Firma;
use App\Models\User;
use App\Services\FirmaService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identificador' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'identificador.required' => 'Escribe tu firma o tu correo del personal.',
            'password.required' => 'Escribe tu contraseña.',
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identificador = trim((string) $this->input('identificador'));
        $password = (string) $this->input('password');
        $correoNormalizado = mb_strtolower($identificador);

        // 1) Personal: siempre por su correo único.
        $personal = User::query()
            ->whereHas('rol', fn ($q) => $q->whereIn('slug', ['operador', 'administrador', 'programador']))
            ->where('activo', true)
            ->where('correo', $correoNormalizado)
            ->first();

        if ($personal) {
            if (! Hash::check($password, $personal->password)) {
                $this->fallar();
            }

            Auth::login($personal, false);
            $this->limpiarIntentos();

            return;
        }

        // 2) Cliente: por su correo de acceso (si lo tiene) o por su firma.
        // El correo de contacto de las radicaciones nunca sirve para ingresar.
        $cliente = null;

        if (filter_var($correoNormalizado, FILTER_VALIDATE_EMAIL)) {
            $cliente = User::query()
                ->where('correo_acceso', $correoNormalizado)
                ->where('activo', true)
                ->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))
                ->first();
        }

        if (! $cliente) {
            $firma = Firma::query()
                ->where('nombre_normalizado', FirmaService::normalizarStatic($identificador))
                ->where('activa', true)
                ->first();

            if ($firma) {
                $cliente = User::query()
                    ->where('firma_id', $firma->id)
                    ->where('activo', true)
                    ->whereHas('rol', fn ($q) => $q->where('slug', 'usuario'))
                    ->first();
            }
        }

        if (! $cliente || ! Hash::check($password, $cliente->password)) {
            $this->fallar();
        }

        Auth::login($cliente, false);
        $this->limpiarIntentos();
    }

    protected function fallar(): never
    {
        $this->registrarFallo();

        throw ValidationException::withMessages([
            'identificador' => 'La firma o el correo, o la contraseña no son correctos.',
        ]);
    }

    protected function registrarFallo(): void
    {
        $firmaKey = $this->throttleKey();
        $ipKey = $this->throttleIpKey();
        $intentos = RateLimiter::attempts($firmaKey) + 1;
        $espera = min(900, 30 * (2 ** min($intentos, 5)));

        RateLimiter::hit($firmaKey, $espera);
        RateLimiter::hit($ipKey, $espera);

        if ($intentos >= 3) {
            Log::warning('login.fallos_repetidos', [
                'identificador' => Str::lower((string) $this->input('identificador')),
                'ip' => $this->ip(),
                'intentos' => $intentos,
            ]);
        }
    }

    protected function limpiarIntentos(): void
    {
        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->throttleIpKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        $firmaBloqueada = RateLimiter::tooManyAttempts($this->throttleKey(), 5);
        $ipBloqueada = RateLimiter::tooManyAttempts($this->throttleIpKey(), 20);

        if (! $firmaBloqueada && ! $ipBloqueada) {
            return;
        }

        event(new Lockout($this));
        $segundos = max(
            RateLimiter::availableIn($this->throttleKey()),
            RateLimiter::availableIn($this->throttleIpKey())
        );
        $minutos = (int) ceil($segundos / 60);
        $mensaje = $minutos <= 1
            ? "Demasiados intentos. Inténtalo de nuevo en {$segundos} segundos."
            : "Demasiados intentos. Inténtalo de nuevo en {$minutos} minutos.";

        throw ValidationException::withMessages(['identificador' => $mensaje]);
    }

    public function throttleKey(): string
    {
        return 'login-firma:'.Str::transliterate(Str::lower((string) $this->input('identificador'))).'|'.$this->ip();
    }

    public function throttleIpKey(): string
    {
        return 'login-ip:'.$this->ip();
    }
}
