<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ config('centro.nombre') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $usuarioMenu = auth()->user();
    $modulosMenu = $usuarioMenu ? $usuarioMenu->modulosVisibles() : collect();
@endphp
<header class="app-header">
    <a class="brand" href="{{ route('inicio') }}">
        <img class="brand-logo" src="{{ asset(config('centro.logo')) }}" alt="" aria-hidden="true" height="34" decoding="async">
        <span>{{ config('centro.nombre') }}</span>
    </a>
    @if($usuarioMenu)
        <div class="app-userbar">
            <div class="app-user-info">
                <span class="app-user-name">{{ $usuarioMenu->nombre }}</span>
                <span class="app-user-role">{{ $usuarioMenu->rol?->nombre }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" data-verificando>
                @csrf
                <button type="submit" class="app-logout" data-submit>Cerrar sesión</button>
            </form>
        </div>
    @endif
</header>
<div class="app-shell">
    <aside class="sidebar" aria-label="Menú principal">
        <nav class="nav">
            <a href="{{ route('inicio') }}" class="{{ request()->routeIs('inicio') ? 'active' : '' }}">Inicio</a>
            @foreach($modulosMenu as $modulo)
                @php
                    $esGestion = $modulo->slug === 'gestion_radicaciones';
                    $esProcesos = $modulo->slug === 'mis_casos';
                    $rutaNombre = $modulo->slug.'.index';
                    $url = \Illuminate\Support\Facades\Route::has($rutaNombre) ? route($rutaNombre) : '#';
                    $prefijo = $esGestion ? 'gestion/radicaciones' : ($esProcesos ? 'mis-casos' : $modulo->slug);
                    $activo = request()->is($prefijo) || request()->is($prefijo.'/*');
                    $etiquetaMenu = $esProcesos ? 'Procesos' : $modulo->nombre;
                @endphp
                <a href="{{ $url }}" class="{{ $activo ? 'active' : '' }}">{{ $etiquetaMenu }}</a>
            @endforeach
        </nav>
    </aside>
    <div class="main">
        <main class="content" id="contenido">
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/auth.js') }}"></script>
@stack('scripts')
</body>
</html>
