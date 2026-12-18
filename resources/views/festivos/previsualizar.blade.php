@extends('layouts.app')

@section('title', 'Previsualizar festivos '.$anio)

@section('content')
    <div class="page-header">
        <div>
            <h1>Festivos de Colombia · {{ $anio }}</h1>
            <p class="muted">Revisa la lista antes de guardarla. Nada se guarda hasta que confirmes.</p>
        </div>
        <a href="{{ route('festivos.index', ['anio' => $anio]) }}" class="btn">Volver</a>
    </div>

    <div class="card-panel">
        <p>
            Se generaron <strong>{{ count($generados) }}</strong> festivos.
            Los que ya existen se actualizarán con el nombre calculado.
        </p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Día</th><th>Nombre</th><th>Situación</th></tr>
                </thead>
                <tbody>
                    @foreach ($generados as $festivo)
                        @php
                            $fecha = \Illuminate\Support\Carbon::parse($festivo['fecha']);
                            $existente = $existentes->get($festivo['fecha']);
                        @endphp
                        <tr>
                            <td>{{ $fecha->format('d/m/Y') }}</td>
                            <td>{{ ucfirst($fecha->translatedFormat('l')) }}</td>
                            <td>{{ $festivo['nombre'] }}</td>
                            <td>
                                <span class="{{ $existente ? 'badge-off' : 'badge-ok' }}">
                                    {{ $existente ? 'Ya existe (se actualiza)' : 'Nuevo' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('festivos.guardar') }}" style="margin-top:20px">
            @csrf
            <input type="hidden" name="anio" value="{{ $anio }}">
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <button type="submit" class="btn btn-primary" onclick="return confirm('¿Guardar los festivos de {{ $anio }}?');">Confirmar y guardar</button>
                <a href="{{ route('festivos.index', ['anio' => $anio]) }}" class="btn">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
