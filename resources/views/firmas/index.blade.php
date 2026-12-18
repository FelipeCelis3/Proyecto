@extends('layouts.app')

@section('title', 'Firmas')

@section('content')
    <div class="page-header">
        <div>
            <h1>Firmas</h1>
            <p class="muted">Cada firma decide qué operadora atiende las radicaciones que la usan.</p>
        </div>
        @puede('firmas', 'crear')
            <a href="{{ route('firmas.create') }}" class="btn btn-primary">Crear firma</a>
        @endpuede
    </div>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    <div class="gestion-stats" aria-label="Resumen de firmas">
        <div class="gestion-stat"><span>Activas</span><strong>{{ $totalActivas }}</strong></div>
        <div class="gestion-stat"><span>Inactivas</span><strong>{{ $totalInactivas }}</strong></div>
    </div>

    <div class="card-panel">
        <form method="GET" action="{{ route('firmas.index') }}" class="filters" role="search">
            <div class="field">
                <label for="q">Buscar</label>
                <input id="q" name="q" type="text" value="{{ $busqueda }}" placeholder="Nombre de la firma u operadora">
            </div>
            <div class="field small">
                <label for="activa">Estado</label>
                <select id="activa" name="activa">
                    <option value="">Todas</option>
                    <option value="activas" @selected($estado === 'activas')>Activas</option>
                    <option value="inactivas" @selected($estado === 'inactivas')>Inactivas</option>
                </select>
            </div>
            <div class="field small">
                <button type="submit" class="btn btn-primary">Filtrar</button>
            </div>
        </form>
    </div>

    <div class="card-panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Firma</th>
                        <th>Tipo</th>
                        <th>Operadora</th>
                        <th>Radicaciones</th>
                        <th>Acceso</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($firmas as $firma)
                        <tr>
                            <td>{{ $firma->nombre }}</td>
                            <td>
                                <span class="{{ $firma->esFija() ? 'badge-ok' : 'badge-off' }}">
                                    {{ $firma->esFija() ? 'Fija' : 'Rotativa' }}
                                </span>
                            </td>
                            <td>
                                @if ($firma->esFija())
                                    {{ $firma->operador?->nombre ?? 'Operadora no disponible' }}
                                @else
                                    Rota entre operadoras activas
                                @endif
                            </td>
                            <td>{{ $firma->radicaciones_count }}</td>
                            <td>
                                <div class="muted" style="font-size:.85em">{{ $firma->cuentaCliente?->correo_acceso ?? 'Sin cuenta de cliente' }}</div>
                            </td>
                            <td>
                                <span class="{{ $firma->activa ? 'badge-ok' : 'badge-off' }}">
                                    {{ $firma->activa ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a class="btn btn-sm" href="{{ route('firmas.edit', $firma) }}">Ver / editar</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="muted">No hay firmas que coincidan con los filtros.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $firmas->links() }}</div>
    </div>
@endsection
