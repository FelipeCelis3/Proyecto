@extends('layouts.app')

@section('title', 'Proceso '.$radicacion->numero)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $radicacion->numero }}</h1>
            <p class="muted">Radicado el {{ $radicacion->created_at?->format('d/m/Y H:i') }}</p>
        </div>
        <a href="{{ route('mis_casos.index') }}" class="btn">Volver a procesos</a>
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

    <div class="grid-2">
        <section class="card-panel">
            <h2 class="section-title">Datos del usuario</h2>
            <dl class="gestion-kv">
                <div><dt>Titular</dt><dd>{{ $radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—') }}</dd></div>
                <div><dt>Cédula</dt><dd>{{ $radicacion->titular_cedula ?: ($radicacion->usuario?->cedula ?? '—') }}</dd></div>
                <div><dt>Correo</dt><dd>{{ $radicacion->titular_correo ?: ($radicacion->usuario?->correo ?? '—') }}</dd></div>
                <div><dt>Firma</dt><dd>{{ $radicacion->firma?->nombre ?? '—' }}</dd></div>
                <div><dt>Operadora</dt><dd>{{ $radicacion->operador?->nombre ?? 'Por asignar' }}</dd></div>
                <div><dt>Estado del proceso</dt><dd>{{ $radicacion->etiquetaEstadoProceso() }}</dd></div>
            </dl>
        </section>

        <section class="card-panel">
            <h2 class="section-title">Subir PDF por etapa</h2>
            <p class="muted">Solo se puede subir el PDF de la etapa actual (desde la etapa 2). Las demás etapas muestran su estado y archivos ya cargados.</p>
            <ol class="gestion-timeline" aria-label="Etapas del proceso">
                @foreach ($radicacion->etapas as $etapa)
                    @php
                        $completada = $etapa->completada_en !== null;
                        $actual = ! $completada && $radicacion->etapaActual()?->id === $etapa->id;
                    @endphp
                    <li class="{{ $completada ? 'is-done' : ($actual ? 'is-current' : 'is-pending') }}"
                        @if ($actual) aria-current="step" @endif>
                        <span class="gestion-timeline-dot" aria-hidden="true">{{ $completada ? '✓' : $etapa->numero }}</span>
                        <div>
                            <p class="gestion-timeline-title">{{ $etapa->nombre }}</p>
                            <p class="gestion-timeline-meta">
                                @if ($completada)
                                    Completada el {{ $etapa->completada_en?->format('d/m/Y H:i') }}
                                @elseif ($actual)
                                    Etapa actual
                                @else
                                    Pendiente
                                @endif
                            </p>
                            @if ($etapa->documentos->isNotEmpty())
                                <ul class="history-list">
                                    @foreach ($etapa->documentos as $documento)
                                        <li>
                                            <a href="{{ route('mis_casos.documentos.descargar', [$radicacion, $documento]) }}">
                                                Versión {{ $documento->version }} · {{ $documento->nombre_original }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($actual && $etapa->numero > 1)
                                @puede('mis_casos', 'editar')
                                    <form method="POST" action="{{ route('mis_casos.etapas.documento', [$radicacion, $etapa->numero]) }}" enctype="multipart/form-data">
                                        @csrf
                                        <div class="field">
                                            <label for="documento-{{ $etapa->id }}">Subir PDF de esta etapa</label>
                                            <input id="documento-{{ $etapa->id }}" name="documento" type="file" accept="application/pdf" required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary">Guardar PDF</button>
                                    </form>
                                @endpuede
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
