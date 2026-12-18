@extends('layouts.app')

@section('title', 'Crear firma')

@section('content')
    <div class="page-header">
        <h1>Crear firma</h1>
        <a href="{{ route('firmas.index') }}" class="btn">Volver</a>
    </div>

    @if ($errors->any())
        <div class="alert show alert-inline" role="alert">Revisa los campos marcados e inténtalo de nuevo.</div>
    @endif

    <div class="card-panel">
        <form method="POST" action="{{ route('firmas.store') }}" novalidate>
            @csrf

            <div class="field">
                <label for="nombre">Nombre de la firma</label>
                <input id="nombre" name="nombre" type="text" maxlength="80" value="{{ old('nombre') }}" required @error('nombre') aria-invalid="true" @enderror>
                <p class="msg">@error('nombre') {{ $message }} @enderror</p>
                <p class="help">El nombre se normaliza para evitar duplicados (mayúsculas, tildes y espacios repetidos no cambian la firma).</p>
            </div>

            <div class="field">
                <label for="operador_id">Operadora fija (opcional)</label>
                <select id="operador_id" name="operador_id" @error('operador_id') aria-invalid="true" @enderror>
                    <option value="">Sin operadora fija (rota en orden)</option>
                    @foreach ($operadoras as $operadora)
                        <option value="{{ $operadora->id }}" @selected((string) old('operador_id') === (string) $operadora->id)>
                            {{ $operadora->nombre }}{{ $operadora->orden ? ' · orden '.$operadora->orden : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="msg">@error('operador_id') {{ $message }} @enderror</p>
                <p class="help">Si no fijas una operadora, la firma rota entre las operadoras activas en cada radicación.</p>
            </div>

            <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Crear firma</button>
                <a href="{{ route('firmas.index') }}" class="btn">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
