@extends('layouts.radicacion')

@section('title', 'Clave de documentos')

@section('content')
    <section class="rad-panel" style="max-width: 560px; margin: 0 auto;">
        <div class="rad-panel-header">
            <div>
                <h1 class="rad-panel-title">Documentos protegidos</h1>
                <p class="rad-panel-sub">Radicación {{ $radicacion->numero }}. Escribe la clave que te entregó el centro para ver los documentos.</p>
            </div>
        </div>
        <div class="rad-panel-body">
            @if ($errors->any())
                <div class="alert show alert-error alert-inline" role="alert">{{ $errors->first('clave') ?: $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('radicaciones.documentos_proceso.clave', $radicacion) }}">
                @csrf
                <div class="field">
                    <label for="clave">Clave</label>
                    <input id="clave" name="clave" type="text" autocomplete="off" required autofocus>
                </div>
                <button type="submit" class="rad-btn rad-btn--primary">Ver documentos</button>
            </form>
        </div>
    </section>
@endsection
