@extends('layouts.app')

@section('title', 'Papelera de radicaciones')

@section('content')
    <div class="page-header">
        <div>
            <h1>Papelera de radicaciones</h1>
            <p class="muted">Radicaciones movidas a la papelera por el programador. Se pueden restaurar.</p>
        </div>
        <a href="{{ route('gestion_radicaciones.index') }}" class="btn">Volver a la lista</a>
    </div>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert show alert-error alert-inline" role="alert">
            <ul class="gestion-errores">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card-panel">
        @if ($radicaciones->isEmpty())
            <p class="muted">No hay radicaciones en la papelera.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Radicado</th>
                            <th>Titular</th>
                            <th>Firma</th>
                            <th>Operadora</th>
                            <th>Movida a papelera</th>
                            <th>Por</th>
                            <th>Motivo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($radicaciones as $radicacion)
                            <tr>
                                <td>{{ $radicacion->numero }}</td>
                                <td>{{ $radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—') }}</td>
                                <td>{{ $radicacion->firma?->nombre ?? '—' }}</td>
                                <td>{{ $radicacion->operador?->nombre ?? 'Por asignar' }}</td>
                                <td>{{ $radicacion->deleted_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $radicacion->eliminadaPor?->nombre ?? '—' }}</td>
                                <td>{{ $radicacion->motivo_eliminacion ?: '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('gestion_radicaciones.papelera.restaurar', $radicacion->id) }}" data-verificando>
                                        @csrf
                                        <div class="field">
                                            <label for="restaurar_nota_{{ $radicacion->id }}">Nota de restauración</label>
                                            <input id="restaurar_nota_{{ $radicacion->id }}" type="text" name="nota" maxlength="1000" required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary" data-submit>Restaurar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $radicaciones->links() }}</div>
        @endif
    </section>
@endsection
