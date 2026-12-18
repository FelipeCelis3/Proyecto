@extends('layouts.app')

@section('title', 'Festivos')

@section('content')
    <div class="page-header">
        <div>
            <h1>Festivos</h1>
            <p class="muted">Calendario de días no hábiles usado para contar los tiempos del proceso.</p>
        </div>
        <a href="{{ route('festivos.previsualizar', ['anio' => $anio]) }}" class="btn btn-primary">Generar festivos de Colombia</a>
    </div>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    <div class="card-panel">
        <form method="GET" action="{{ route('festivos.index') }}" class="filters">
            <div class="field small">
                <label for="anio">Año</label>
                <input id="anio" name="anio" type="number" min="2000" max="2100" step="1" value="{{ $anio }}">
            </div>
            <div class="field small">
                <button type="submit" class="btn btn-primary">Ver</button>
            </div>
        </form>
        @if ($anios->isNotEmpty())
            <p class="help">
                Años con festivos guardados:
                @foreach ($anios as $registro)
                    <a href="{{ route('festivos.index', ['anio' => $registro->anio]) }}">{{ $registro->anio }} ({{ $registro->total }})</a>@if (! $loop->last) · @endif
                @endforeach
            </p>
        @endif
    </div>

    <div class="card-panel">
        <h2 class="section-title" style="margin-top:0">Festivos de {{ $anio }}</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Día</th><th>Nombre</th></tr>
                </thead>
                <tbody>
                    @forelse ($festivos as $festivo)
                        <tr>
                            <td>{{ $festivo->fecha?->format('d/m/Y') }}</td>
                            <td>{{ ucfirst($festivo->fecha?->translatedFormat('l')) }}</td>
                            <td>{{ $festivo->nombre }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">No hay festivos guardados para este año.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
