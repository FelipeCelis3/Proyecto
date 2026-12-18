@extends('layouts.radicacion')

@section('title', 'Mis radicaciones')

@section('content')
    @php
        $formatoCop = function ($valor) {
            if ($valor === null) return null;
            return '$ ' . number_format((float) $valor, 0, ',', '.');
        };
        $totalCasos = $historial->total();
        $nombreFirma = $usuario->firma?->nombre ?? $usuario->nombre;
    @endphp

    @if (session('estado'))
        <div class="rad-panel" style="margin-bottom:1.25rem;border-left:4px solid #0f766e;">
            <div class="rad-panel-body" style="padding:1rem 1.25rem;">
                <strong style="color:#0f172a;">{{ session('estado') }}</strong>
            </div>
        </div>
    @endif

    <header class="rad-hero">
        <div class="rad-hero-body">
            <p class="rad-hero-eyebrow">Portal del usuario</p>
            <h1 class="rad-page-title">Mis radicaciones</h1>
            <p class="rad-page-lead">Hola, {{ $nombreFirma }}. Consulta el estado de tus solicitudes y el avance de cada proceso.</p>
            <p style="margin-top:1rem;"><a class="rad-logout" href="{{ route('radicacion.publica.create') }}" style="text-decoration:none;">Nueva radicación</a></p>
        </div>
        <div class="rad-hero-stats" aria-label="Resumen de tus radicaciones">
            <div class="rad-hero-stat">
                <strong>{{ number_format($totalCasos, 0, ',', '.') }}</strong>
                <span>{{ $totalCasos === 1 ? 'Radicación' : 'Radicaciones' }}</span>
            </div>
            <div class="rad-hero-stat">
                <strong>{{ $formatoCop($deudaTotal) }}</strong>
                <span>Deuda total</span>
            </div>
        </div>
    </header>

    @if (! $seleccionada)
        <section class="rad-panel rad-empty-panel" aria-label="Sin radicaciones">
            <div class="rad-empty">
                <span class="rad-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/></svg>
                </span>
                <strong>Aún no tienes radicaciones</strong>
                <p>Cuando se reciba una radicación asociada a tu correo, aparecerá aquí con su seguimiento.</p>
            </div>
        </section>
    @else
        @php
            $etapas = $seleccionada->etapas;
            $etapaActualId = $seleccionada->etapaActual()?->id;
            $totalPagado = $seleccionada->totalPagado();
            $saldo = $seleccionada->saldo();
            $porcentaje = $seleccionada->porcentajePago();
            $estadoPago = $seleccionada->estadoPago();
            $valorTotal = $seleccionada->valor_total;
            $completadas = $etapas->whereNotNull('completada_en')->count();
            $totalEtapas = $etapas->count();
            $avanceEtapas = $totalEtapas > 0 ? min(100, max(0, round($completadas / $totalEtapas * 100))) : 0;
            $procesoCompleto = $etapas->firstWhere('numero', 5)?->completada_en !== null;
        @endphp

        <div class="rad-grid">
            <aside class="rad-panel rad-historial" aria-labelledby="titulo-historial">
                <div class="rad-panel-header">
                    <div>
                        <h2 id="titulo-historial" class="rad-panel-title">Historial</h2>
                        <p class="rad-panel-sub">Tus radicaciones, de la más reciente a la más antigua.</p>
                    </div>
                    <span class="rad-count">{{ number_format($totalCasos, 0, ',', '.') }}</span>
                </div>
                @if ($seleccionada->etapas->firstWhere('numero', 5)?->completada_en !== null)
                    <p class="rad-panel-body" style="padding-bottom:0">
                        <a class="rad-doc-link" href="{{ route('radicaciones.documentos_proceso', $seleccionada) }}">Visualiza tu proceso</a>
                    </p>
                @endif
                <div class="rad-panel-body">
                    @if ($historial->isEmpty())
                        <p class="rad-panel-sub">No hay radicaciones para mostrar.</p>
                    @else
                        <ul class="rad-history-list">
                            @foreach ($historial as $item)
                                @php
                                    $activaItem = (int) $item->id === (int) $seleccionada->id;
                                    $etapaItem = $item->etapaActual();
                                    $estadoTexto = $etapaItem?->nombre ?? 'Finalizado';
                                @endphp
                                <li class="rad-history-item {{ $activaItem ? 'active' : '' }}">
                                    <a href="{{ route('radicaciones.show', $item) }}" @if($activaItem) aria-current="true" @endif>
                                        <span class="rad-history-marker" aria-hidden="true"></span>
                                        <span class="rad-history-info">
                                            <span class="rad-history-name">{{ $item->titular_nombre ?: $usuario->nombre }}</span>
                                            <span class="rad-history-meta">
                                                <span class="rad-history-stage {{ $etapaItem ? '' : 'is-finished' }}">{{ $estadoTexto }}</span>
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        @if ($historial->hasPages())
                            <nav class="rad-pagination" aria-label="Paginación del historial">
                                @if ($historial->onFirstPage())
                                    <span class="rad-page-link disabled" aria-hidden="true">Anterior</span>
                                @else
                                    <a class="rad-page-link" href="{{ $historial->previousPageUrl() }}">Anterior</a>
                                @endif

                                @foreach ($historial->getUrlRange(1, $historial->lastPage()) as $pagina => $url)
                                    @if ($pagina == $historial->currentPage())
                                        <span class="rad-page-link active" aria-current="page">{{ $pagina }}</span>
                                    @else
                                        <a class="rad-page-link" href="{{ $url }}">{{ $pagina }}</a>
                                    @endif
                                @endforeach

                                @if ($historial->hasMorePages())
                                    <a class="rad-page-link" href="{{ $historial->nextPageUrl() }}">Siguiente</a>
                                @else
                                    <span class="rad-page-link disabled" aria-hidden="true">Siguiente</span>
                                @endif
                            </nav>
                        @endif
                    @endif
                </div>
            </aside>

            <section class="rad-panel rad-seguimiento" aria-labelledby="titulo-seguimiento">
                <div class="rad-panel-header">
                    <div>
                        <h2 id="titulo-seguimiento" class="rad-panel-title">Seguimiento</h2>
                        <p class="rad-panel-sub">Avance de la radicación seleccionada.</p>
                    </div>
                </div>
                <div class="rad-panel-body">
                    <div class="rad-process-meta">
                        @if ($totalEtapas > 0)
                            <span class="rad-meta-item">
                                <span>Etapas completadas</span>
                                <strong>{{ $completadas }} de {{ $totalEtapas }}</strong>
                            </span>
                        @endif
                        @if (isset($sesionActual) && $sesionActual?->ingreso_en)
                            @php
                                $ingresoTxt = $sesionActual->ingreso_en->copy()->timezone('America/Bogota')->format('d/m/Y g:i a');
                                $salidaTxt = $sesionActual->salida_en
                                    ? $sesionActual->salida_en->copy()->timezone('America/Bogota')->format('d/m/Y g:i a')
                                    : null;
                            @endphp
                            <span class="rad-meta-item">
                                <span>Ingreso</span>
                                <strong>{{ $ingresoTxt }}</strong>
                            </span>
                            @if ($salidaTxt)
                                <span class="rad-meta-item">
                                    <span>Salida</span>
                                    <strong>{{ $salidaTxt }}</strong>
                                </span>
                            @endif
                        @endif
                    </div>

                    @if ($etapas->isEmpty())
                        <p class="rad-panel-sub">Todavía no hay etapas registradas para esta radicación.</p>
                    @else
                        <div class="rad-stage-progress" aria-hidden="true">
                            <span style="width: {{ $avanceEtapas }}%"></span>
                        </div>

                        <ol class="rad-stepper" aria-label="Etapas del proceso">
                            @foreach ($etapas as $etapa)
                                @php
                                    $completada = $etapa->completada_en !== null;
                                    $esActual = ! $completada && $etapaActualId === $etapa->id;
                                    $clase = $completada ? 'done' : ($esActual ? 'current' : 'pending');
                                    $marcador = $completada ? '✓' : (string) $etapa->numero;
                                    $documento = $completada ? $etapa->documentos->first() : null;
                                    $fechaEtapa = null;
                                    if ($completada && (int) $etapa->numero >= 2 && $etapa->completada_en) {
                                        $momento = $etapa->completada_en->copy()->timezone('America/Bogota');
                                        $fechaEtapa = $momento->format('d/m/Y g:i') . ' ' . ($momento->format('a') === 'am' ? 'a. m.' : 'p. m.');
                                    }
                                @endphp
                                <li class="rad-step {{ $clase }}" @if($esActual) aria-current="step" @endif>
                                    <span class="rad-step-dot" aria-hidden="true">{{ $marcador }}</span>
                                    <div class="rad-step-body">
                                        <p class="rad-step-title">{{ $etapa->nombre }}</p>
                                        <p class="rad-step-desc">
                                            {{ $completada ? 'Completada' : ($esActual ? 'En curso' : 'Pendiente') }}
                                            @if ($fechaEtapa)
                                                · {{ $fechaEtapa }}
                                                @if ($documento?->subidoPor?->nombre)
                                                    · Subido por {{ $documento->subidoPor->nombre }}
                                                @endif
                                            @endif
                                        </p>
                                        @if ($documento)
                                            <a class="rad-doc-link" href="{{ route('radicaciones.documentos.descargar', [$seleccionada, $documento]) }}">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                                                Ver documento
                                            </a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>

                        @if ($procesoCompleto)
                            <div class="rad-approved" role="status">
                                <span class="rad-approved-icon" aria-hidden="true">✓</span>
                                <a href="{{ route('radicaciones.documentos_proceso', $seleccionada) }}">Visualiza tu proceso</a>
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            <section class="rad-panel rad-datos" aria-labelledby="titulo-datos">
                <div class="rad-case-hero">
                    <p class="rad-case-label">Titular de la radicación</p>
                    <p class="rad-case-name">{{ $seleccionada->titular_nombre ?: ($seleccionada->usuario?->nombre ?? '—') }}</p>
                    <p class="rad-case-cedula">C.C. {{ $seleccionada->titular_cedula ?: ($seleccionada->usuario?->cedula ?? '—') }}</p>
                    <span class="rad-badge rad-badge-proceso">{{ $seleccionada->numero }}</span>
                </div>
                <div class="rad-panel-body">
                    <dl class="rad-kv">
                        <div class="rad-kv-row">
                            <dt>Abogado</dt>
                            <dd>{{ $seleccionada->abogado_nombre ?: '—' }}</dd>
                        </div>
                        @if (filled($seleccionada->abogado_cedula))
                        <div class="rad-kv-row">
                            <dt>Cédula abogado</dt>
                            <dd>{{ $seleccionada->abogado_cedula }}</dd>
                        </div>
                        @endif
                        @if (filled($seleccionada->abogado_tarjeta_profesional))
                        <div class="rad-kv-row">
                            <dt>Tarjeta profesional</dt>
                            <dd>{{ $seleccionada->abogado_tarjeta_profesional }}</dd>
                        </div>
                        @endif
                        <div class="rad-kv-row">
                            <dt>Operadora que atiende</dt>
                            <dd>{{ $seleccionada->operador?->nombre ?? 'Por asignar' }}</dd>
                        </div>
                        <div class="rad-kv-row">
                            <dt>Tipo de proceso</dt>
                            <dd>{{ $seleccionada->etiquetaTipoProceso() }}</dd>
                        </div>
                        @if ($seleccionada->etiquetaArea())
                        <div class="rad-kv-row">
                            <dt>Área</dt>
                            <dd>{{ $seleccionada->etiquetaArea() }}</dd>
                        </div>
                        @endif
                        <div class="rad-kv-row">
                            <dt>Asesor</dt>
                            <dd>{{ $seleccionada->asesor?->nombre ?? 'Por asignar' }}</dd>
                        </div>
                        <div class="rad-kv-row">
                            <dt>Estado de pago</dt>
                            <dd>
                                <span class="rad-pay-status {{ $estadoPago === 'Pagado' ? 'is-paid' : '' }}">{{ $estadoPago }}</span>
                            </dd>
                        </div>
                    </dl>

                    <div class="rad-payment" aria-label="Estado de pago">
                        <div class="rad-payment-head">
                            <span class="rad-payment-label">Avance de pago</span>
                            <span class="rad-payment-pct">{{ $porcentaje !== null ? number_format($porcentaje, 0, ',', '.') . ' %' : 'Por definir' }}</span>
                        </div>
                        <div class="rad-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $porcentaje !== null ? (int) round($porcentaje) : 0 }}" aria-label="Porcentaje pagado">
                            <div class="rad-progress-bar {{ $estadoPago === 'Pagado' ? 'is-paid' : '' }}" style="width: {{ $porcentaje !== null ? min(100, max(0, $porcentaje)) : 0 }}%"></div>
                        </div>

                        <div class="rad-payment-amounts">
                            <div class="rad-amount">
                                <span>Ha pagado</span>
                                <strong>{{ $valorTotal !== null ? $formatoCop($totalPagado) : 'Por definir' }}</strong>
                            </div>
                            <div class="rad-amount">
                                <span>Debe</span>
                                <strong>{{ $saldo !== null ? $formatoCop($saldo) : 'Por definir' }}</strong>
                            </div>
                        </div>

                        @if ($seleccionada->pagoAprobado())
                            <div class="rad-approved" role="status">
                                <span class="rad-approved-icon" aria-hidden="true">✓</span> Aprobado
                            </div>
                        @endif
                    </div>

                    <div class="rad-deuda">
                        <span>Deuda total acumulada</span>
                        <strong>{{ $formatoCop($deudaTotal) }}</strong>
                        @if ($conValorPorDefinir)
                            <p class="rad-panel-sub">Una o más radicaciones tienen el valor total por definir; su saldo no se incluye en esta suma.</p>
                        @endif
                    </div>

                    @if ($seleccionada->archivos->isNotEmpty())
                        <div class="rad-archivos">
                            <span class="rad-archivos-title">Documentos adjuntos</span>
                            <ul class="rad-docs">
                                @foreach ($seleccionada->archivos as $archivo)
                                    <li>
                                        <a href="{{ route('radicaciones.archivos.descargar', [$seleccionada, $archivo]) }}">{{ $archivo->nombre_original }}</a>
                                        <span class="rad-docs-size">{{ $archivo->tamanoLegible() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    @endif
@endsection
