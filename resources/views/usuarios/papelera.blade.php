@extends('layouts.app')

@section('title', 'Papelera de usuarios')

@section('content')
    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Usuarios</p>
            <h1>Papelera de usuarios</h1>
            <p class="page-subtitle">Usuarios eliminados. No pueden ingresar y se pueden restaurar.</p>
        </div>
        <a href="{{ route('usuarios.index') }}" class="btn">← Volver a la lista</a>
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
        @if ($usuarios->isEmpty())
            <p class="muted">No hay usuarios en la papelera.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Eliminado</th>
                            <th>Por</th>
                            <th>Motivo</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <td>{{ $usuario->nombre }}</td>
                                <td>{{ $usuario->correo }}</td>
                                <td>{{ $usuario->rol?->nombre ?? '—' }}</td>
                                <td>{{ $usuario->deleted_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $usuario->eliminadoPor?->nombre ?? '—' }}</td>
                                <td>{{ $usuario->motivo_eliminacion ?: '—' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('usuarios.restaurar', $usuario->id) }}" data-verificando>
                                        @csrf
                                        <div class="field">
                                            <label for="restaurar_usuario_{{ $usuario->id }}">Nota de restauración</label>
                                            <input id="restaurar_usuario_{{ $usuario->id }}" type="text" name="nota" maxlength="1000" required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary" data-submit>Restaurar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $usuarios->links() }}</div>
        @endif
    </section>
@endsection
