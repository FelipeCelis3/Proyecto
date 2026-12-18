@extends('layouts.app')

@section('title', 'Firma '.$firma->nombre)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $firma->nombre }}</h1>
            <p class="muted">Creada el {{ $firma->created_at?->format('d/m/Y') }}.</p>
        </div>
        <a href="{{ route('firmas.index') }}" class="btn">Volver</a>
    </div>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert show alert-inline" role="alert">Revisa los campos marcados e inténtalo de nuevo.</div>
    @endif

    <div class="card-panel">
        <h2 class="section-title" style="margin-top:0">Datos de la firma</h2>
        <p>
            Estado:
            <span class="{{ $firma->activa ? 'badge-ok' : 'badge-off' }}">{{ $firma->activa ? 'Activa' : 'Inactiva' }}</span>
        </p>
        <p>
            Tipo:
            <span class="{{ $firma->esFija() ? 'badge-ok' : 'badge-off' }}">{{ $firma->esFija() ? 'Fija' : 'Rotativa' }}</span>
            <span class="muted">
                {{ $firma->esFija() ? 'Siempre va a '.$firma->operador?->nombre : 'Rota entre las operadoras activas en cada radicación' }}
            </span>
        </p>

        @puede('firmas', 'editar')
            <form method="POST" action="{{ route('firmas.update', $firma) }}" novalidate>
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="nombre">Nombre de la firma</label>
                    <input id="nombre" name="nombre" type="text" maxlength="80" value="{{ old('nombre', $firma->nombre) }}" required @error('nombre') aria-invalid="true" @enderror>
                    <p class="msg">@error('nombre') {{ $message }} @enderror</p>
                </div>

                <div class="field">
                    <label for="operador_id">Operadora fija (opcional)</label>
                    <select id="operador_id" name="operador_id" @error('operador_id') aria-invalid="true" @enderror>
                        <option value="" @selected(old('operador_id', $firma->operador_id) === null || old('operador_id', $firma->operador_id) === '')>Sin operadora fija (rota en orden)</option>
                        @foreach ($operadoras as $operadora)
                            <option value="{{ $operadora->id }}" @selected((string) old('operador_id', $firma->operador_id) === (string) $operadora->id)>
                                {{ $operadora->nombre }}{{ $operadora->orden ? ' · orden '.$operadora->orden : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="msg">@error('operador_id') {{ $message }} @enderror</p>
                    <p class="help">Los cambios solo afectan radicaciones futuras. Deja esta opción vacía para volver a rotativa.</p>
                </div>

                <div style="margin-top:16px">
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        @else
            <dl class="gestion-kv">
                <div><dt>Operadora</dt><dd>{{ $firma->operador?->nombre ?? 'Sin operadora fija' }}</dd></div>
            </dl>
        @endpuede
    </div>

    <div class="card-pan    <div class="card-panel">
        <h2 class="section-title" style="margin-top:0">Cuenta de cliente</h2>
        <p>Correo de acceso: <strong>{{ $firma->cuentaCliente?->correo_acceso ?? 'Sin cuenta de cliente todavía' }}</strong></p>
        <p class="help">Las cuentas de cliente las crea y administra el centro.</p>
    </div>

    @if ($firma->activa)
        @puede('firmas', 'editar')
            <div class="card-panel">
                <h2 class="section-title" style="margin-top:0">Desactivar firma</h2>
                <p class="muted">La firma no se elimina: conserva su historial. Las radicaciones nuevas que usen esta firma serán rechazadas.</p>
                <form method="POST" action="{{ route('firmas.desactivar', $firma) }}" onsubmit="return confirm('¿Desactivar esta firma?');">
                    @csrf
                    <button type="submit" class="btn">Desactivar firma</button>
                </form>
            </div>
        @endpuede
    @endif
@endsection
