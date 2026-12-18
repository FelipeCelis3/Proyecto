@extends('layouts.auth')

@section('title', 'Cambiar contraseña')
@section('aria_access', 'Cambio de contraseña')

@section('content')
    <h2>Cambiar contraseña</h2>
    <p class="lead">Por seguridad, debes actualizar tu contraseña antes de continuar.</p>

    @if (session('estado'))
        <div class="alert show alert-success" role="status">{{ session('estado') }}</div>
    @endif

    @if ($errors->any() && !$errors->has('password_actual') && !$errors->has('password'))
        <div class="alert show" role="alert">No fue posible actualizar la contraseña. Revisa los datos e inténtalo de nuevo.</div>
    @endif

    <form method="POST" action="{{ route('password.cambio.actualizar') }}" novalidate data-verificando>
        @csrf

        <div class="field">
            <label for="password_actual">Contraseña actual</label>
            <div class="control">
                <input id="password_actual" name="password_actual" type="password" class="has-btn" autocomplete="current-password"
                       aria-describedby="passwordActualMsg" @error('password_actual') aria-invalid="true" @enderror>
                <button type="button" class="toggle" data-toggle-password="password_actual" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
            </div>
            <p id="passwordActualMsg" class="msg">@error('password_actual') {{ $message }} @enderror</p>
        </div>

        <div class="field">
            <label for="password">Nueva contraseña</label>
            <div class="control">
                <input id="password" name="password" type="password" class="has-btn" autocomplete="new-password"
                       aria-describedby="passwordMsg" @error('password') aria-invalid="true" @enderror>
                <button type="button" class="toggle" data-toggle-password="password" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
            </div>
            <p id="passwordMsg" class="msg">@error('password') {{ $message }} @enderror</p>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmar nueva contraseña</label>
            <div class="control">
                <input id="password_confirmation" name="password_confirmation" type="password" class="has-btn" autocomplete="new-password" aria-describedby="passwordConfirmMsg">
                <button type="button" class="toggle" data-toggle-password="password_confirmation" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
            </div>
            <p id="passwordConfirmMsg" class="msg"></p>
        </div>

        <p class="note" style="margin-top:0;margin-bottom:20px;border-top:0;padding-top:0;">
            @if (auth()->user()?->tieneRol('usuario'))
                La contraseña debe tener al menos {{ max(8, (int) config('radicacion.firma_password.min_caracteres', 10)) }} caracteres e incluir una mayúscula, una minúscula y un número.<br>
                Esta contraseña la usa toda tu firma. Si la cambias, avísales a tus compañeros.
            @else
                La contraseña debe tener al menos 8 caracteres e incluir una mayúscula, una minúscula y un número.
            @endif
        </p>

        <button class="submit" type="submit" data-submit>Actualizar contraseña</button>
    </form>
@endsection
