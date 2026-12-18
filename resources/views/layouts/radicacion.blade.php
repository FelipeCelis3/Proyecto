<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mis radicaciones') · {{ config('centro.nombre') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/radicaciones.css') }}">
</head>
<body class="rad-shell">
@php
    $usuarioSesion = auth()->user();
    $nombreSesionMostrar = $usuarioSesion?->tieneRol('usuario')
        ? (($usuarioSesion->firma?->nombre) ?? $usuarioSesion->nombre)
        : $usuarioSesion?->nombre;
    $partesSesion = $nombreSesionMostrar ? (preg_split('/\s+/u', trim((string) $nombreSesionMostrar)) ?: []) : [];
    $inicialesSesion = mb_strtoupper(mb_substr($partesSesion[0] ?? '', 0, 1));
    if (count($partesSesion) > 1) {
        $inicialesSesion .= mb_strtoupper(mb_substr(end($partesSesion), 0, 1));
    }
@endphp
<a class="skip-link" href="#contenido-principal">Saltar al contenido principal</a>
<header class="rad-topbar" role="banner">
    <div class="rad-topbar-inner">
        <a class="rad-brand" href="{{ route('radicaciones.index') }}" aria-label="{{ config('centro.nombre') }}">
            <img class="rad-brand-logo" src="{{ asset(config('centro.logo')) }}" alt="" aria-hidden="true" height="38" decoding="async">
            <span class="rad-brand-name">{{ config('centro.nombre') }}</span>
        </a>
        <div class="rad-userbar">
            @if ($usuarioSesion?->tieneRol('usuario'))
                <a class="rad-logout" href="{{ route('radicacion.publica.create') }}" style="text-decoration:none;">Radicación</a>
            @endif
            <span class="rad-user-avatar" aria-hidden="true">{{ $inicialesSesion ?: '·' }}</span>
            <span class="rad-user-meta">
                <span class="rad-user-label">{{ $usuarioSesion?->tieneRol('usuario') ? 'Sesión activa de la firma' : 'Sesión activa' }}</span>
                <span class="rad-user-name">{{ $nombreSesionMostrar }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}" data-verificando>
                @csrf
                <button type="submit" class="rad-logout" data-submit>Cerrar sesión</button>
            </form>
        </div>
    </div>
</header>
<main id="contenido-principal" class="rad-main" tabindex="-1">
    @yield('content')
</main>
</body>
</html>
