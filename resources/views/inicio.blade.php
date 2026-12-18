@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    <div class="card-panel">
        <h1 style="font-family: var(--serif); margin-top:0;">Hola, {{ $usuario->nombre }}</h1>
        <p class="muted">Has ingresado correctamente al sistema.</p>
        <div class="badge" style="display:inline-block;padding:4px 10px;border-radius:999px;background:color-mix(in srgb,var(--brand) 14%,transparent);color:var(--brand);font-size:.85rem;font-weight:600;margin:8px 0 16px;">
            Rol: {{ $usuario->rol?->nombre ?? 'Sin rol' }}
        </div>

        @if (session('estado'))
            <div class="alert show alert-success" role="status" style="margin-top:12px">{{ session('estado') }}</div>
        @endif

        @php
            $tieneVentanas = $usuario->modulosVisibles()->isNotEmpty();
        @endphp

        @if (! $tieneVentanas)
            <div class="alert show alert-inline" role="status" style="background:color-mix(in srgb,var(--brand) 10%,transparent);color:var(--ink);border-left-color:var(--brand);display:block;">
                Aún no tienes ventanas asignadas. Comunícate con el personal del centro.
            </div>
        @else
            <p>Selecciona una ventana en el menú para comenzar.</p>
        @endif
    </div>
@endsection
