@extends('layouts.auth')

@section('title', 'Iniciar sesión')
@section('aria_access', 'Inicio de sesión')

@section('content')
    <h2>Iniciar sesión</h2>
    <p class="lead">Ingresa con tu firma (si eres cliente) o con tu correo (si eres del personal).</p>

    @if (session('estado'))
        <div class="alert show alert-success" role="status">{{ session('estado') }}</div>
    @endif

    @if ($errors->has('identificador'))
        <div class="alert show" role="alert">{{ $errors->first('identificador') }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" novalidate data-verificando>
        @csrf

        <div class="field">
            <label for="identificador">Firma o correo del personal</label>
            <input id="identificador" name="identificador" type="text" autocomplete="username" placeholder="Tu firma o nombre@correo.com"
                   value="{{ old('identificador') }}"
                   @error('identificador') aria-invalid="true" @enderror>
            <p class="msg">@error('identificador') {{ $message }} @enderror</p>
        </div>

        <div class="field">
            <label for="password">Contraseña</label>
            <div class="control">
                <input id="password" name="password" type="password" class="has-btn" autocomplete="current-password"
                       aria-describedby="passwordMsg"
                       @error('password') aria-invalid="true" @enderror>
                <button type="button" class="toggle" data-toggle-password="password" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
            </div>
            <p id="passwordMsg" class="msg">@error('password') {{ $message }} @enderror</p>
        </div>

        <div class="row"><span class="help">¿Olvidaste tu contraseña? Comunícate con el centro para restablecerla.</span></div>
        <button class="submit" type="submit" data-submit>Ingresar</button>
    </form>

    <p class="note">¿No tienes acceso? Comunícate con el centro.</p>
@endsection
