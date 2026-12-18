@extends('layouts.app')

@section('title', 'Procesos')

@section('content')
    <div class="page-header">
        <h1>Procesos</h1>
        <p class="muted">Procesos asignados a ti. Usa el buscador para filtrar por número, titular, cédula o firma.</p>
    </div>

    <div class="card-panel">
        <form method="GET" action="{{ route('mis_casos.index') }}" class="filters" role="search">
            <div class="field">
                <label for="q">Buscar</label>
                <input id="q" name="q" type="text" value="{{ $q }}" placeholder="Titular, cédula, firma o número">
            </div>
            <div class="field small">
                <button type="submit" class="btn btn-primary">Buscar</button>
            </div>
        </form>
    </div>

    <div class="card-panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Titular</th>
                        <th>Cédula</th>
                        <th>Firma</th>
                        <th>Etapa actual</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($casos as $caso)
                        <tr>
                            <td>{{ $caso->numero }}</td>
                            <td>{{ $caso->titular_nombre ?: '—' }}</td>
                            <td>{{ $caso->titular_cedula ?: '—' }}</td>
                            <td>{{ $caso->firma?->nombre ?? '—' }}</td>
                            <td>{{ $caso->etiquetaEstadoProceso() }}</td>
                            <td>{{ $caso->created_at?->format('d/m/Y') }}</td>
                            <td><a class="btn btn-sm" href="{{ route('mis_casos.show', $caso) }}">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted">No tiene procesos asignados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $casos->links() }}</div>
    </div>
@endsection
