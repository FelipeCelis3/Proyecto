@extends('layouts.app')

@section('title', 'Historial de accesos')

@section('content')
    <div class="page-header">
        <h1>Historial de accesos</h1>
    </div>

    <div class="card-panel">
        <form method="GET" action="{{ route('historial_accesos.index') }}" class="filters" role="search">
            <div class="field">
                <label for="q">Buscar usuario</label>
                <input id="q" name="q" type="text" value="{{ $filtros['q'] }}" placeholder="Nombre, cédula o correo">
            </div>
            <div class="field small">
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="abierta" @selected($filtros['estado'] === 'abierta')>En curso</option>
                    <option value="cerrada" @selected($filtros['estado'] === 'cerrada')>Cerrada</option>
                </select>
            </div>
            <div class="field small">
                <label for="desde">Desde</label>
                <input id="desde" name="desde" type="date" value="{{ $filtros['desde'] }}">
            </div>
            <div class="field small">
                <label for="hasta">Hasta</label>
                <input id="hasta" name="hasta" type="date" value="{{ $filtros['hasta'] }}">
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
                        <th>Usuario</th>
                        <th>Cédula</th>
                        <th>Ingreso</th>
                        <th>Última actividad</th>
                        <th>Salida</th>
                        <th>Duración</th>
                        <th>Cierre</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sesiones as $sesion)
                        <tr>
                            <td>{{ $sesion->usuario?->nombre ?? 'Usuario eliminado' }}</td>
                            <td>{{ $sesion->usuario?->cedula ?? '—' }}</td>
                            <td>{{ $sesion->ingreso_en?->format('d/m/Y H:i') }}</td>
                            <td>{{ $sesion->ultima_actividad?->format('d/m/Y H:i') }}</td>
                            <td>{{ $sesion->salida_en?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $sesion->duracion() }}</td>
                            <td>
                                @if ($sesion->salida_en === null)
                                    <span class="badge-ok">En curso</span>
                                @else
                                    {{ $sesion->etiquetaMotivoSalida() }}
                                @endif
                            </td>
                            <td>{{ $sesion->ip ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="muted">No hay sesiones que coincidan con los filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $sesiones->links() }}</div>
    </div>
@endsection
